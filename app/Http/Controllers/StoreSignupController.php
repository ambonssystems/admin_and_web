<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Store;
use App\Models\TestUser;
use App\Services\EmailGuard;
use App\Services\PartnerOtp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** User (any business) sign-up: details, email OTP, then a pending account. */
class StoreSignupController extends Controller
{
    private function identity(Request $request): array
    {
        $d = $request->validate([
            'store_name' => ['required', 'string', 'max:150', new \App\Rules\Plain('title')],
            'owner_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'state' => ['required', Rule::in(array_keys(Store::districts()))],
            'city' => ['required', 'string', Rule::in(Store::districts()[is_string($s = $request->input('state')) ? $s : ''] ?? [])],
            'product' => ['required', Rule::exists('demo_products', 'slug')->where('is_active', true)],
        ], ['product.required' => 'Please choose a product.', 'product.exists' => 'Please choose a product.', 'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.', 'email.email' => 'Enter a valid email address.']);
        $d['email'] = strtolower(trim($d['email']));

        $taken = Store::where('email', $d['email'])->orWhere('mobile', $d['mobile'])->exists()
            || Partner::where('email', $d['email'])->orWhere('mobile', $d['mobile'])->exists()
            || TestUser::where('email', $d['email'])->orWhere('mobile', $d['mobile'])->exists();
        if ($taken) throw ValidationException::withMessages(['email' => 'An account with this email or mobile already exists. Use Login to continue.']);
        if ($problem = EmailGuard::problem($d['email'])) throw ValidationException::withMessages(['email' => $problem]);

        return $d;
    }

    public function create()
    {
        return view('partner.store-signup', ['otp' => PartnerOtp::settings(), 'products' => \Illuminate\Support\Facades\DB::table('demo_products')->where('is_active', true)->orderBy('position')->orderBy('id')->get(['slug', 'name'])]);
    }

    public function requestOtp(Request $request): JsonResponse
    {
        $d = $this->identity($request);
        $r = PartnerOtp::issue('apply', $d['email'], $d['mobile'], $request->ip(), $d['owner_name']);
        if (isset($r['error'])) return response()->json(['message' => $r['error'], 'retry_after' => $r['retry_after']], 429);

        return response()->json($r + ['email_masked' => PartnerOtp::mask($d['email'])]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:64'], 'code' => ['required', 'string', 'max:10']]);
        $r = PartnerOtp::verify($d['token'], 'apply', $d['code'], 'store');

        return $r['ok'] ? response()->json(['verified' => true]) : response()->json(['message' => $r['error']], 422);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['otp_token' => ['required', 'string', 'max:64']], ['otp_token.required' => 'Please verify your email first.']);
        $d = $this->identity($request);
        if (!PartnerOtp::consume($request->input('otp_token'), $d['email'])) {
            return response()->json(['message' => 'Your email verification has expired. Please verify again.'], 422);
        }
        $store = Store::create($d + ['status' => 'pending', 'email_verified_at' => now()]);
        $store->forceFill(['last_login_at' => now()])->save();
        \App\Services\VisitorTracker::linkLead('store', $store->id, 'Store sign-up: ' . $store->store_name);
        \App\Services\StoreLifecycle::assignSubdomain($store);
        \App\Services\WelcomeMail::queueUser($store);
        $request->session()->regenerate();
        $request->session()->forget(['partner_id', 'test_user_id']);
        $request->session()->put('store_id', $store->id);

        return response()->json(['redirect' => route('store.dashboard')], 201);
    }
}
