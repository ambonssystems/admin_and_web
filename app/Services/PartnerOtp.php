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
        $len = 6;   // always 6 digits: a 4-digit code is too easy to guess

        return [
            'length' => $len,
            'expiry_min' => max(1, min(60, (int) $g('otp_expiry_min', '10'))),
            'resend_seconds' => max(15, min(600, (int) $g('otp_resend_seconds', '60'))),
            'admin_max_attempts' => max(1, min(10, (int) $g('admin_max_attempts', '5'))),
            'store_max_attempts' => max(1, min(10, (int) $g('store_max_attempts', $g('otp_max_attempts', '5')))),
            'partner_max_attempts' => max(1, min(10, (int) $g('partner_max_attempts', $g('otp_max_attempts', '5')))),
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

    /** ra******89@gmail.com: first and last two letters of the name part, 6-8 stars in the middle whatever the name's length, domain shown whole. */
    public static function mask(string $email): string
    {
        [$u, $d] = explode('@', $email) + ['', ''];
        $n = mb_strlen($u);
        [$head, $tail] = $n >= 6 ? [2, 2] : ($n >= 4 ? [1, 1] : [1, 0]);

        return mb_substr($u, 0, $head) . str_repeat('*', max(6, min(8, $n - $head - $tail))) . ($tail ? mb_substr($u, -$tail) : '') . '@' . $d;
    }

    /** @return array{token:string, seconds_left:int}|array{error:string, retry_after:int} */
    /** $test = a Test user signing in: the fixed test code is used and nothing is emailed. Real users always get a real code. */
    public static function issue(string $purpose, string $email, ?string $mobile, ?string $ip, ?string $name = null, bool $test = false): array
    {
        $s = self::settings();
        $sent = DB::table('partner_otps')->where('purpose', $purpose)->where('email', $email);
        if ($purpose === 'login') {
            // The wait is per browser, so another device or window can log in too; the account still gets at most 5 mails in 10 minutes.
            $mine = 'otp_at.' . hash('sha256', $email);
            $since = now()->timestamp - (int) session($mine, 0);
            if ($since < $s['resend_seconds'] && (clone $sent)->exists()) return ['error' => 'Please wait before requesting another code.', 'retry_after' => $s['resend_seconds'] - $since];
            if (!$test && (clone $sent)->where('sent_at', '>', now()->subMinutes(10))->count() >= 5) return ['error' => 'Too many codes were sent to this account. Please try again in 10 minutes.', 'retry_after' => 600];
        } elseif ($last = $sent->orderByDesc('id')->first()) {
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
            PartnerMail::sendRendered($email, MailTemplate::render('otp', ['code' => $code, 'name' => $name, 'minutes' => $s['expiry_min']]), 'verify');
        }

        if ($purpose === 'login') session([$mine => now()->timestamp]);

        return ['token' => $token, 'resend_seconds' => $s['resend_seconds'], 'expiry_min' => $s['expiry_min'], 'length' => $s['length'], 'test' => $test];
    }

    /** @return array{ok:bool, error?:string} */
    public static function verify(string $token, string $purpose, string $code, ?string $who = null): array
    {
        $s = self::settings();
        $row = DB::table('partner_otps')->where('token', $token)->where('purpose', $purpose)->first();
        if (!$row || $row->consumed_at) return ['ok' => false, 'error' => 'This code is no longer valid. Please request a new one.'];
        if (strtotime($row->expires_at) < time()) return ['ok' => false, 'error' => 'This code has expired. Please request a new one.'];
        $max = $s[($who ?? self::who((string) $row->mobile)) . '_max_attempts'];
        if ($row->attempts >= $max) return ['ok' => false, 'error' => 'Too many wrong attempts. Please request a new code.'];

        $code = trim($code);
        $good = hash_equals($row->code_hash, self::hash($token, $code));
        if (!$good) {
            DB::table('partner_otps')->where('id', $row->id)->increment('attempts');
            $left = $max - $row->attempts - 1;

            return ['ok' => false, 'error' => $left > 0 ? "Incorrect code. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.' : 'Too many wrong attempts. Please request a new code.'];
        }
        if (!$row->verified_at) DB::table('partner_otps')->where('id', $row->id)->update(['verified_at' => now()]);   // an already-verified token needs the right code again, never "any code"

        return ['ok' => true, 'email' => $row->email, 'mobile' => $row->mobile];
    }

    /** Which limit a login code falls under. */
    private static function who(string $mobile): string
    {
        if (str_starts_with($mobile, 'store:')) return 'store';

        return str_starts_with($mobile, 'test:') && \App\Models\TestUser::find((int) substr($mobile, 5))?->type === 'store' ? 'store' : 'partner';
    }

    /** Marks a verified apply-OTP as used (one application per verification). */
    public static function consume(string $token, string $email): bool
    {
        return DB::table('partner_otps')->where('token', $token)->where('purpose', 'apply')->where('email', $email)
            ->whereNotNull('verified_at')->whereNull('consumed_at')->where('expires_at', '>', now()->subMinutes(30))
            ->update(['consumed_at' => now()]) === 1;
    }
}
