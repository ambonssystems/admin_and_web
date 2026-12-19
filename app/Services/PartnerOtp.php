<?php

namespace App\Services;

use App\Models\MarketingSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Email OTP for the partner application and partner login. Settings live in marketing_settings (admin Partners tab). */
class PartnerOtp
{
    public static function settings(): array
    {
        $g = fn ($k, $d) => MarketingSetting::getVal($k, $d) ?? $d;
        $len = (int) $g('otp_length', '6');
        $len = in_array($len, [4, 6], true) ? $len : 6;

        return [
            'length' => $len,
            'expiry_min' => max(1, min(60, (int) $g('otp_expiry_min', '10'))),
            'resend_seconds' => max(15, min(600, (int) $g('otp_resend_seconds', '60'))),
            'max_attempts' => max(1, min(10, (int) $g('otp_max_attempts', '5'))),
            'sender_email' => $g('otp_sender_email', 'verify@ambons.com'),
            'sender_name' => $g('otp_sender_name', 'Ambons Systems'),
            'test_enabled' => $g('otp_test_enabled', '0') === '1',
            'test_code' => $g('otp_test_code', ''),
        ];
    }

    public static function testMode(): bool
    {
        $s = self::settings();

        return $s['test_enabled'] && preg_match('/^\d{' . $s['length'] . '}$/', $s['test_code']);
    }

    private static function hash(string $token, string $code): string
    {
        return hash_hmac('sha256', $token . '|' . $code, (string) config('app.key'));
    }

    public static function mask(string $email): string
    {
        [$u, $d] = explode('@', $email) + ['', ''];

        return substr($u, 0, 1) . str_repeat('*', max(2, strlen($u) - 1)) . '@' . $d;
    }

    /** @return array{token:string, seconds_left:int}|array{error:string, retry_after:int} */
    /** $test = a Test user signing in: the fixed test code is used and nothing is emailed. Real users always get a real code. */
    public static function issue(string $purpose, string $email, ?string $mobile, ?string $ip, ?string $name = null, bool $test = false): array
    {
        $s = self::settings();
        $last = DB::table('partner_otps')->where('purpose', $purpose)->where('email', $email)->orderByDesc('id')->first();
        if ($last) {
            $elapsed = now()->timestamp - strtotime($last->sent_at);
            if ($elapsed < $s['resend_seconds']) return ['error' => 'Please wait before requesting another code.', 'retry_after' => $s['resend_seconds'] - $elapsed];
        }

        $code = $test ? $s['test_code'] : str_pad((string) random_int(0, 10 ** $s['length'] - 1), $s['length'], '0', STR_PAD_LEFT);
        $token = Str::random(48);
        DB::table('partner_otps')->insert([
            'token' => $token, 'purpose' => $purpose, 'email' => $email, 'mobile' => $mobile, 'code_hash' => self::hash($token, $code),
            'expires_at' => now()->addMinutes($s['expiry_min']), 'sent_at' => now(), 'ip' => $ip, 'created_at' => now(),
        ]);

        if (!$test) {
            PartnerMail::sendRendered($email, MailTemplate::render('otp', ['code' => $code, 'name' => $name, 'minutes' => $s['expiry_min']]));
        }

        return ['token' => $token, 'resend_seconds' => $s['resend_seconds'], 'expiry_min' => $s['expiry_min'], 'length' => $s['length'], 'test' => $test];
    }

    /** @return array{ok:bool, error?:string} */
    public static function verify(string $token, string $purpose, string $code): array
    {
        $s = self::settings();
        $row = DB::table('partner_otps')->where('token', $token)->where('purpose', $purpose)->first();
        if (!$row || $row->consumed_at) return ['ok' => false, 'error' => 'This code is no longer valid. Please request a new one.'];
        if (strtotime($row->expires_at) < time()) return ['ok' => false, 'error' => 'This code has expired. Please request a new one.'];
        if ($row->attempts >= $s['max_attempts']) return ['ok' => false, 'error' => 'Too many wrong attempts. Please request a new code.'];
        if ($row->verified_at) return ['ok' => true, 'email' => $row->email, 'mobile' => $row->mobile];

        $code = trim($code);
        $good = hash_equals($row->code_hash, self::hash($token, $code));
        if (!$good) {
            DB::table('partner_otps')->where('id', $row->id)->increment('attempts');
            $left = $s['max_attempts'] - $row->attempts - 1;

            return ['ok' => false, 'error' => $left > 0 ? "Incorrect code. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.' : 'Too many wrong attempts. Please request a new code.'];
        }
        DB::table('partner_otps')->where('id', $row->id)->update(['verified_at' => now()]);

        return ['ok' => true, 'email' => $row->email, 'mobile' => $row->mobile];
    }

    /** Marks a verified apply-OTP as used (one application per verification). */
    public static function consume(string $token, string $email): bool
    {
        return DB::table('partner_otps')->where('token', $token)->where('purpose', 'apply')->where('email', $email)
            ->whereNotNull('verified_at')->whereNull('consumed_at')->where('expires_at', '>', now()->subMinutes(30))
            ->update(['consumed_at' => now()]) === 1;
    }
}
