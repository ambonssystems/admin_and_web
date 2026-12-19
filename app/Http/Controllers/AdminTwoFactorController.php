<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use App\Services\Totp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Authenticator-app (TOTP) two-factor for admins. One secret per admin; turning it off keeps the secret, only an explicit reset replaces it. */
class AdminTwoFactorController extends Controller
{
    private const COOKIE = 'ambons_admin_td';
    private const TRUST_DAYS = 30;
    private const MAX_ATTEMPTS = 5;
    private const PENDING_TTL = 600;

    // ---------- login step 2 ----------

    public static function deviceTrusted(Request $request, AdminUser $admin): bool
    {
        $token = $request->cookie(self::COOKIE);
        if (!is_string($token) || $token === '') {
            return false;
        }
        $row = DB::table('admin_trusted_devices')
            ->where('admin_user_id', $admin->id)->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        if (!$row) {
            return false;
        }
        DB::table('admin_trusted_devices')->where('id', $row->id)->update(['last_used_at' => now()]);
        return true;
    }

    public static function beginChallenge(Request $request, AdminUser $admin): void
    {
        $request->session()->put('ambons_admin_2fa', ['id' => $admin->id, 'at' => time()]);
    }

    public function challenge(Request $request, AdminController $auth): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:32'], 'remember' => ['nullable', 'boolean']]);
        $pending = $request->session()->get('ambons_admin_2fa');
        $admin = is_array($pending) && time() - ($pending['at'] ?? 0) <= self::PENDING_TTL ? AdminUser::find($pending['id']) : null;
        if (!$admin || !$admin->requiresTwoFactor()) {
            $request->session()->forget('ambons_admin_2fa');
            return response()->json(['message' => 'Your sign-in expired. Enter your email and password again.', 'restart' => true], 401);
        }

        $key = '2fa:' . $admin->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json(['message' => 'Too many wrong codes. Try again in ' . ceil(RateLimiter::availableIn($key) / 60) . ' minute(s).'], 429);
        }

        if (!$this->acceptCode($admin, $data['code'])) {
            RateLimiter::hit($key, 300);
            $left = max(0, self::MAX_ATTEMPTS - RateLimiter::attempts($key));
            return response()->json(['message' => "That code is not right. {$left} attempt(s) left."], 422);
        }

        RateLimiter::clear($key);
        $request->session()->forget('ambons_admin_2fa');
        $response = $auth->completeLogin($request, $admin);
        if (!empty($data['remember'])) {
            $token = Str::random(48);
            DB::table('admin_trusted_devices')->insert([
                'admin_user_id' => $admin->id, 'token_hash' => hash('sha256', $token),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'expires_at' => now()->addDays(self::TRUST_DAYS), 'last_used_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $response->cookie(self::COOKIE, $token, self::TRUST_DAYS * 1440, '/', null, $request->isSecure(), true, false, 'lax');
        }
        return $response;
    }

    /** A 6-digit authenticator code (never reused) or a one-time recovery code. */
    private function acceptCode(AdminUser $admin, string $input): bool
    {
        $digits = preg_replace('/\s+/', '', $input);
        if (preg_match('/^\d{6}$/', $digits)) {
            $step = Totp::verify($admin->two_factor_secret, $digits);
            if ($step === null || ($admin->two_factor_last_step !== null && $step <= $admin->two_factor_last_step)) {
                return false;
            }
            $admin->forceFill(['two_factor_last_step' => $step])->save();
            return true;
        }
        $norm = strtolower(str_replace([' ', '-'], '', $input));
        $codes = $admin->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $hash) {
            if (Hash::check($norm, $hash)) {
                unset($codes[$i]);
                $admin->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                return true;
            }
        }
        return false;
    }

    // ---------- settings (signed-in admin) ----------

    private function me(Request $request): AdminUser
    {
        return AdminUser::findOrFail($request->session()->get('ambons_admin_id'));
    }

    private function status(AdminUser $a): array
    {
        return [
            'enabled' => $a->two_factor_enabled,
            'configured' => $a->two_factor_configured,
            'pending_setup' => $a->two_factor_secret !== null && !$a->two_factor_configured,
            'recovery_left' => count($a->two_factor_recovery_codes ?? []),
            'trusted_devices' => DB::table('admin_trusted_devices')->where('admin_user_id', $a->id)->where('expires_at', '>', now())->count(),
        ];
    }

    private function passwordOk(Request $request, AdminUser $a): bool
    {
        return Hash::check((string) $request->input('password', ''), $a->password);
    }

    private const BAD_PASS = ['message' => 'Enter your current password to do this.'];

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->status($this->me($request)));
    }

    /** Idempotent: re-opening setup returns the same pending secret; an already-confirmed admin never gets a new one here. */
    public function setup(Request $request): JsonResponse
    {
        $a = $this->me($request);
        if ($a->two_factor_configured) {
            return response()->json(['message' => 'Authenticator is already set up. Reset it first if you need a new one.'], 409);
        }
        if ($a->two_factor_secret === null) {
            $a->forceFill(['two_factor_secret' => Totp::generateSecret()])->save();
        }
        return response()->json(['secret' => $a->two_factor_secret, 'uri' => Totp::uri($a->two_factor_secret, $a->email)] + $this->status($a->fresh()));
    }

    public function confirm(Request $request): JsonResponse
    {
        $a = $this->me($request);
        $request->validate(['code' => ['required', 'string', 'max:16']]);
        if ($a->two_factor_secret === null || $a->two_factor_configured) {
            return response()->json(['message' => 'Start setup first.'], 409);
        }
        $key = '2fa-setup:' . $a->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json(['message' => 'Too many wrong codes. Wait a few minutes.'], 429);
        }
        $step = Totp::verify($a->two_factor_secret, (string) $request->input('code'));
        if ($step === null) {
            RateLimiter::hit($key, 300);
            return response()->json(['message' => 'That code is not right. Check the time on your phone and try again.'], 422);
        }
        RateLimiter::clear($key);
        $codes = $this->newRecoveryCodes($a);
        $a->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_enabled' => true, 'two_factor_last_step' => $step])->save();
        return response()->json(['recovery_codes' => $codes] + $this->status($a->fresh()));
    }

    public function enable(Request $request): JsonResponse
    {
        $a = $this->me($request);
        if (!$this->passwordOk($request, $a)) {
            return response()->json(self::BAD_PASS, 422);
        }
        if (!$a->two_factor_configured) {
            return response()->json(['message' => 'Set up your authenticator first.', 'needs_setup' => true], 409);
        }
        $a->forceFill(['two_factor_enabled' => true])->save();
        return response()->json($this->status($a->fresh()));
    }

    public function disable(Request $request): JsonResponse
    {
        $a = $this->me($request);
        if (!$this->passwordOk($request, $a)) {
            return response()->json(self::BAD_PASS, 422);
        }
        $a->forceFill(['two_factor_enabled' => false])->save();
        DB::table('admin_trusted_devices')->where('admin_user_id', $a->id)->delete();
        return response()->json($this->status($a->fresh()));
    }

    public function recovery(Request $request): JsonResponse
    {
        $a = $this->me($request);
        if (!$this->passwordOk($request, $a)) {
            return response()->json(self::BAD_PASS, 422);
        }
        if (!$a->two_factor_configured) {
            return response()->json(['message' => 'Set up your authenticator first.'], 409);
        }
        return response()->json(['recovery_codes' => $this->newRecoveryCodes($a)] + $this->status($a->fresh()));
    }

    /** The only way to get a new secret: an explicit reset. */
    public function reset(Request $request): JsonResponse
    {
        $a = $this->me($request);
        if (!$this->passwordOk($request, $a)) {
            return response()->json(self::BAD_PASS, 422);
        }
        $a->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_enabled' => false, 'two_factor_last_step' => null, 'two_factor_recovery_codes' => null])->save();
        DB::table('admin_trusted_devices')->where('admin_user_id', $a->id)->delete();
        return response()->json($this->status($a->fresh()));
    }

    public function forgetDevices(Request $request): JsonResponse
    {
        $a = $this->me($request);
        DB::table('admin_trusted_devices')->where('admin_user_id', $a->id)->delete();
        return response()->json($this->status($a));
    }

    private function newRecoveryCodes(AdminUser $a): array
    {
        $plain = [];
        for ($i = 0; $i < 8; $i++) {
            $plain[] = strtolower(Str::random(5) . '-' . Str::random(5));
        }
        $a->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $plain)])->save();
        return $plain;
    }
}
