<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Store;
use App\Models\TestUser;
use App\Services\PartnerOtp;
use App\Services\PlanTestUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The single login: email, mobile or ID (AP-1023 partner, AS-2045 store) + emailed OTP. The account type is detected here. Test users use the fixed Test OTP code. */
class PartnerAuthController extends Controller
{
    private const SESSION = ['partner_id', 'store_id', 'test_user_id'];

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

    /** @return array{0:string,1:string} column + value, or ['id', 'P|S:number'] */
    private function key(string $id): array
    {
        $id = trim($id);
        if (preg_match('/^A([PS])-?(\d{3,8})$/i', $id, $m)) return ['id', strtoupper($m[1]) . ':' . ((int) $m[2] - ($m[1] === 'P' || $m[1] === 'p' ? 1000 : 2000))];
        $id = strtolower($id);

        return filter_var($id, FILTER_VALIDATE_EMAIL) ? ['email', $id] : ['mobile', preg_replace('/\D/', '', $id)];
    }

    public function sendCode(Request $request): JsonResponse
    {
        $d = $request->validate(['identifier' => ['required', 'string', 'max:190']]);
        [$col, $val] = $this->key($d['identifier']);
        $missing = response()->json(['message' => 'No account found for this email, mobile number or ID.'], 404);

        $partner = $store = $tu = null;
        if ($col === 'id') {
            [$kind, $n] = explode(':', $val);
            if ($n < 1) return $missing;
            $kind === 'P' ? $partner = Partner::find($n) : $store = Store::where('is_demo', false)->find($n);
        } else {
            $tu = TestUser::where($col, $val)->first();
            $partner = $tu ? null : Partner::where($col, $val)->first();
            $store = ($tu || $partner) ? null : Store::where('is_demo', false)->where($col, $val)->first();
        }

        if (($only = $request->session()->get('login_store')) && (($check = $tu ? PlanTestUsers::storeFor($tu) : $store)?->subdomain !== $only)) {
            return response()->json(['message' => 'This login is only for the owner of this store.'], 403);
        }
        if ($tu) {   // test accounts never receive real mail
            if (!$tu->is_enabled || !PartnerOtp::testMode()) return response()->json(['message' => 'This test account is turned off.'], 403);
            $r = PartnerOtp::issue('login', 'test-user-' . $tu->id . '@test.invalid', 'test:' . $tu->id, $request->ip(), $tu->name, true);
            $masked = 'your test account';
        } elseif ($partner || $store) {
            $email = ($partner ?? $store)->email;
            if (!$email) return response()->json(['message' => 'No email is saved for this account. Please contact support.'], 422);
            $r = PartnerOtp::issue('login', $email, $partner ? $partner->mobile : 'store:' . $store->id, $request->ip(), $partner ? $partner->name : $store->owner_name);
            $masked = PartnerOtp::mask($email);
        } else {
            return $missing;
        }
        if (isset($r['error'])) return response()->json(['message' => $r['error'], 'retry_after' => $r['retry_after']], 429);

        return response()->json($r + ['email_masked' => $masked]);
    }

    public function verify(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:64'], 'code' => ['required', 'string', 'max:10']]);
        $r = PartnerOtp::verify($d['token'], 'login', $d['code']);
        if (!$r['ok']) return response()->json(['message' => $r['error']], 422);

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
        if (($only = $request->session()->get('login_store')) && !($key === 'store_id' && Store::find($id)?->subdomain === $only)) {
            return response()->json(['message' => 'This login is only for the owner of this store.'], 403);
        }
        $request->session()->regenerate();
        $request->session()->forget([...self::SESSION, 'login_store']);
        $request->session()->put($key, $id);
        if ($key === 'store_id') Store::whereKey($id)->update(['last_login_at' => now()]);
        DB::table('partner_otps')->where('token', $d['token'])->update(['consumed_at' => now()]);

        return response()->json(['redirect' => $url]);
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
        $request->session()->forget(self::SESSION);

        return redirect()->route('partner.login');
    }
}
