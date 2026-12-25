<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Store;
use App\Models\TestUser;
use App\Services\PartnerOtp;
use App\Services\PlanTestUsers;
use App\Services\Security;
use App\Services\StoreAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** The single login: email, mobile or ID (AP-1023 partner, AS-2045 store). A store owner who has set a password uses it; otherwise, and for forgot password, an emailed OTP. */
class PartnerAuthController extends Controller
{
    private const SESSION = ['partner_id', 'store_id', 'test_user_id', 'support_store', 'setup_skipped', 'otp_login', 'login_2fa'];

    private function home(Request $request): ?string
    {
        if (Partner::whereKey($request->session()->get('partner_id'))->exists()) return route('partner.account');
        if (Store::whereKey($request->session()->get('store_id'))->exists()) return route('store.dashboard');
        if ($tu = TestUser::whereKey($request->session()->get('test_user_id'))->first()) return $tu->type === 'store' ? route('store.dashboard') : route('partner.account');

        return null;
    }

    public function loginPage(Request $request): View|RedirectResponse
    {
        if ($url = $this->home($request)) return redirect($url);
        $request->session()->forget(self::SESSION);   // stale ids
        // Opened from a store's own site: only that store's owner may log in here.
        $only = (string) $request->query('store');
        preg_match('/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', $only) ? $request->session()->put('login_store', $only) : $request->session()->forget('login_store');

        return view('partner.login', ['otp' => PartnerOtp::settings()]);
    }

    /** The login shown at <store address>/admin. */
    public function storeLogin(Request $request): View|RedirectResponse
    {
        $store = $request->attributes->get('admin_store');
        abort_unless($store, 404);
        if ((int) $request->session()->get('store_id') === $store->id) return redirect()->route('store.dashboard');
        $request->session()->put('login_store', $store->subdomain);

        return view('partner.login', ['otp' => PartnerOtp::settings(), 'store' => $store]);
    }

    /** The one store this login is limited to, if any: the store's own host, or the store whose /admin was opened. */
    private function only(Request $request): ?string
    {
        return $request->attributes->get('admin_store')?->subdomain ?? $request->session()->get('login_store');
    }

    /** @return array{0:string,1:string} column + value, or ['id', 'P|S:number'] */
    private function key(string $id): array
    {
        $id = trim($id);
        if (preg_match('/^A([PS])-?(\d{3,8})$/i', $id, $m)) return ['id', strtoupper($m[1]) . ':' . ((int) $m[2] - ($m[1] === 'P' || $m[1] === 'p' ? 1000 : 2000))];
        $id = strtolower($id);

        return filter_var($id, FILTER_VALIDATE_EMAIL) ? ['email', $id] : ['mobile', preg_replace('/\D/', '', $id)];
    }

    /** @return array{0:?Partner,1:?Store,2:?TestUser}|JsonResponse the account behind an email, mobile or ID, if this login may open it */
    private function find(Request $request, string $identifier): array|JsonResponse
    {
        [$col, $val] = $this->key($identifier);
        $missing = response()->json(['message' => 'No account found for this email, mobile number or ID.'], 404);

        $partner = $store = $tu = null;
        $only = $this->only($request);
        $own = $only ? Store::where('subdomain', $only)->where('is_demo', false)->first() : null;
        // on a store's own login its email, mobile or ID wins, even if the same person is also a partner
        if ($own && ($col === 'id' ? $val === 'S:' . $own->id : $val !== '' && strtolower((string) $own->$col) === $val)) {
            $store = $own;
        } elseif ($col === 'id') {
            [$kind, $n] = explode(':', $val);
            if ($n < 1) return $missing;
            $kind === 'P' ? $partner = Partner::find($n) : $store = Store::where('is_demo', false)->find($n);
        } else {
            $tu = TestUser::where($col, $val)->first();
            $partner = $tu ? null : Partner::where($col, $val)->first();
            $store = ($tu || $partner) ? null : Store::where('is_demo', false)->where($col, $val)->first();
        }

        if ($only && (($check = $tu ? PlanTestUsers::storeFor($tu) : $store)?->subdomain !== $only)) {
            return response()->json(['message' => 'This login is only for the owner of this store.'], 403);
        }
        if (!$partner && !$store && !$tu) return $missing;

        return [$partner, $store, $tu];
    }

    public function sendCode(Request $request): JsonResponse
    {
        $d = $request->validate(['identifier' => ['required', 'string', 'max:190'], 'forgot' => ['nullable', 'boolean']]);
        $found = $this->find($request, $d['identifier']);
        if ($found instanceof JsonResponse) return $found;
        [$partner, $store, $tu] = $found;
        // a store with a password is not mailed a code every morning
        if ($store?->password && !$request->boolean('forgot')) return response()->json(['password' => true]);

        if ($tu) {   // test accounts never receive real mail
            if (!$tu->is_enabled || !PartnerOtp::testMode()) return response()->json(['message' => 'This test account is turned off.'], 403);
            $r = PartnerOtp::issue('login', 'test-user-' . $tu->id . '@test.invalid', 'test:' . $tu->id, $request->ip(), $tu->name, true);
            $masked = 'your test account';
        } else {
            $email = ($partner ?? $store)->email;
            if (!$email) return response()->json(['message' => 'No email is saved for this account. Please contact support.'], 422);
            $r = PartnerOtp::issue('login', $email, $partner ? $partner->mobile : 'store:' . $store->id, $request->ip(), $partner ? $partner->name : $store->owner_name);
            $masked = PartnerOtp::mask($email);
        }
        if (isset($r['error'])) return response()->json(['message' => $r['error'], 'retry_after' => $r['retry_after']], 429);
        if ($store?->password) StoreAuth::log($request, $store->id, 'forgot');

        return response()->json($r + ['email_masked' => $masked]);
    }

    public function password(Request $request): JsonResponse
    {
        $d = $request->validate(['identifier' => ['required', 'string', 'max:190'], 'password' => ['required', 'string', 'max:100']]);
        $found = $this->find($request, $d['identifier']);
        if ($found instanceof JsonResponse) return $found;
        $store = $found[1];
        $wrong = response()->json(['message' => 'Wrong password. Press "Forgot password" if you do not remember it.'], 422);
        if (!$store?->password) return $wrong;

        $key = 'store-pass:' . $store->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Too many wrong tries. Wait a few minutes, or press "Forgot password".'], 429);
        }
        if (!Hash::check($d['password'], $store->password)) {
            RateLimiter::hit($key, 900);
            StoreAuth::log($request, $store->id, 'bad_password');
            Security::log($request, 'failed_login', $store->id);

            return $wrong;
        }
        RateLimiter::clear($key);

        if ($store->two_factor) {
            $r = PartnerOtp::issue('login', $store->email, 'store:' . $store->id, $request->ip(), $store->owner_name);
            if (isset($r['error'])) return response()->json(['message' => $r['error'], 'retry_after' => $r['retry_after']], 429);
            $request->session()->put('login_2fa', $r['token']);

            return response()->json($r + ['email_masked' => PartnerOtp::mask($store->email)]);
        }
        $this->enter($request, 'store_id', $store->id);
        StoreAuth::log($request, $store->id, 'login');

        return response()->json(['redirect' => $this->landing($request)]);
    }

    /** Where a store owner goes after login: the scanner, if they came from the Store app QR. */
    private function landing(Request $request, ?string $url = null): string
    {
        return $request->session()->pull('login_scan') ? route('store.billing', ['scan' => 1]) : ($url ?? route('store.dashboard'));
    }

    private function enter(Request $request, string $key, int $id): void
    {
        $request->session()->regenerate();
        $request->session()->forget([...self::SESSION, 'login_store']);
        $request->session()->put($key, $id);
        if ($key === 'store_id') Store::whereKey($id)->update(['last_login_at' => now()]);
    }

    public function verify(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:64'], 'code' => ['required', 'string', 'max:10']]);
        $r = PartnerOtp::verify($d['token'], 'login', $d['code']);
        if (!$r['ok']) {
            $who = (string) DB::table('partner_otps')->where('token', $d['token'])->where('purpose', 'login')->value('mobile');
            if (str_starts_with($who, 'store:') && Store::whereKey((int) substr($who, 6))->exists()) StoreAuth::log($request, (int) substr($who, 6), 'bad_code');

            return response()->json(['message' => $r['error']], 422);
        }

        $m = (string) $r['mobile'];
        $notFound = response()->json(['message' => 'Account not found.'], 404);
        if (str_starts_with($m, 'test:')) {
            $tu = TestUser::where('is_enabled', true)->find((int) substr($m, 5));
            if (!$tu) return $notFound;
            $site = $tu->type === 'store' ? PlanTestUsers::storeFor($tu) : null;
            [$key, $id, $url] = $site ? ['store_id', $site->id, route('store.dashboard')]
                : ['test_user_id', $tu->id, $tu->type === 'store' ? route('store.dashboard') : route('partner.account')];
        } elseif (str_starts_with($m, 'store:')) {
            $s = Store::where('is_demo', false)->find((int) substr($m, 6));
            if (!$s) return $notFound;
            [$key, $id, $url] = ['store_id', $s->id, route('store.dashboard')];
        } else {
            $p = Partner::where('mobile', $m)->first();
            if (!$p) return $notFound;
            if (!\App\Services\PartnerTerms::accepted($p)) {   // no consent record: no session
                DB::table('partner_otps')->where('token', $d['token'])->update(['consumed_at' => now()]);

                return response()->json(['message' => 'Your account is missing the partner terms consent. Please contact support.'], 403);
            }
            [$key, $id, $url] = ['partner_id', $p->id, route('partner.account')];
        }
        if (($only = $this->only($request)) && !($key === 'store_id' && Store::find($id)?->subdomain === $only)) {
            return response()->json(['message' => 'This login is only for the owner of this store.'], 403);
        }
        $secondStep = $request->session()->get('login_2fa') === $d['token'];
        $this->enter($request, $key, $id);
        DB::table('partner_otps')->where('token', $d['token'])->update(['consumed_at' => now()]);
        if ($key === 'store_id' && str_starts_with($m, 'store:')) {
            if ($secondStep) {
                StoreAuth::log($request, $id, 'login');
            } else {
                // first time, or forgot password: the password can be set without the old one
                $request->session()->put('otp_login', $id);
                if (Store::whereKey($id)->value('password')) $url = route('store.account');
                else StoreAuth::log($request, $id, 'login');
            }
        }

        return response()->json(['redirect' => $key === 'store_id' ? $this->landing($request, $url) : $url]);
    }

    /** Admin shortcut from OTP & Test setup: opens the dashboard as that test user (needs the admin session and Test OTP mode). */
    public function testLogin(Request $request, TestUser $testUser): RedirectResponse
    {
        abort_unless($request->session()->get('ambons_admin_logged_in', false) && $testUser->is_enabled && PartnerOtp::testMode(), 403);
        $request->session()->forget(self::SESSION);
        $site = $testUser->type === 'store' ? PlanTestUsers::storeFor($testUser) : null;
        $request->session()->put($site ? 'store_id' : 'test_user_id', $site->id ?? $testUser->id);

        return redirect($testUser->type === 'store' ? route('store.dashboard') : route('partner.account'));
    }

    public function account(Request $request): View|RedirectResponse
    {
        if ($tu = TestUser::where('is_enabled', true)->find($request->session()->get('test_user_id'))) {
            if ($tu->type === 'store') return redirect()->route('store.dashboard');
            $p = new Partner(['name' => $tu->name, 'mobile' => $tu->mobile ?? '-', 'email' => $tu->email,
                'status' => $tu->status === 'locked' ? 'approved' : $tu->status, 'admin_note' => $tu->status === 'rejected' ? 'This is a demo rejection.' : null]);
            $p->is_locked = $tu->status === 'locked';
            $p->lock_note = $p->is_locked ? 'This is a demo lock note.' : null;

            return view('partner.status', ['partner' => $p, 'loggedIn' => true, 'isTest' => true, 'testType' => $tu->type] + StoreDashboardController::plansForView());
        }
        $p = Partner::find($request->session()->get('partner_id'));
        if (!$p) return redirect()->route('partner.login');

        return view('partner.status', ['partner' => $p, 'loggedIn' => true] + StoreDashboardController::plansForView());
    }

    public function logout(Request $request): RedirectResponse
    {
        $store = Store::find($request->session()->get('store_id'));
        $support = $request->session()->has('support_store');
        $request->session()->forget(self::SESSION);
        if ($support) return redirect(\App\Services\Support::isAdmin($request) ? '/admin' : '/support');

        // a store owner goes back to their own admin address
        return $store?->subdomain ? redirect()->away($store->adminUrl()) : redirect()->route('partner.login');
    }
}
