<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Records suspicious requests (admin, store and partner side) and blocks addresses. */
class Security
{
    // shortcut: fixed limits; make them admin settings if real traffic needs different ones.
    private const AUTO_HITS = 30;      // this many events ...
    private const AUTO_MINUTES = 10;   // ... in this many minutes
    private const AUTO_BLOCK_MINUTES = 60;
    private const LOG_CAP = 200;       // most harmless entries one address can add in AUTO_MINUTES, so nobody can fill the table

    /** Only these count towards a block. A missing page or a mistyped form is noted, never punished. */
    public const ATTACKS = ['probe', 'failed_login', 'wrong_code', 'licence_download', 'too_many_requests', 'bad_form_token', 'admin_no_session', 'not_allowed'];
    public const KINDS = [...self::ATTACKS, 'not_found', 'rejected_input', 'refused', 'wrong_method', 'bad_request'];

    public static function blocked(string $ip): bool
    {
        try {
            return DB::table('blocked_ips')->where('ip', $ip)->where(fn ($q) => $q->whereNull('until')->orWhere('until', '>', now()))->exists();
        } catch (\Illuminate\Database\QueryException) {
            return false;   // table not there yet: never take the site down for this
        }
    }

    public static function isPublic(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    public static function block(string $ip, string $reason, ?int $minutes = null): void
    {
        DB::table('blocked_ips')->updateOrInsert(['ip' => $ip], ['reason' => $reason, 'until' => $minutes ? now()->addMinutes($minutes) : null, 'created_at' => now()]);
    }

    public static function log(Request $request, string $kind, ?int $storeId = null): void
    {
        try {
            $ip = (string) $request->ip();
            $attack = in_array($kind, self::ATTACKS, true);
            $recent = fn () => DB::table('security_events')->where('ip', $ip)->where('created_at', '>', now()->subMinutes(self::AUTO_MINUTES));
            if (!$attack && $recent()->count() >= self::LOG_CAP) return;
            DB::table('security_events')->insert(['ip' => $ip, 'kind' => $kind, 'path' => mb_substr('/' . ltrim($request->path(), '/'), 0, 190),
                'agent' => mb_substr((string) $request->userAgent(), 0, 190), 'store_id' => $storeId, 'created_at' => now()]);
            if ($attack && self::isPublic($ip) && $recent()->whereIn('kind', self::ATTACKS)->count() >= self::AUTO_HITS && !self::blocked($ip)) {
                self::block($ip, 'Automatic: too many bad requests', self::AUTO_BLOCK_MINUTES);
            }
        } catch (\Illuminate\Database\QueryException) {
        }
    }

    /** What a finished request says about an attack, or null for a normal one. */
    public static function classify(Request $request, int $status): ?string
    {
        $path = strtolower($request->path());
        if ($status === 404 && preg_match('#(^|/)(\.env|\.git|wp-admin|wp-login|wp-content|phpmyadmin|xmlrpc\.php|vendor/|\.aws|config\.php)#', $path)) return 'probe';
        if ($status === 429) return 'too_many_requests';
        if ($status === 419) return 'bad_form_token';
        if ($request->isMethod('POST') && in_array($status, [401, 403, 422], true) && preg_match('#^(api/admin/login(/2fa)?|login/verify)$#', $path)) return 'failed_login';
        if ($status === 401 && str_starts_with($path, 'api/admin/')) return 'admin_no_session';
        if ($request->isMethod('POST') && in_array($status, [403, 422], true) && preg_match('#(^|/)(signup/store|become-a-partner|licence)/verify$#', $path)) return 'wrong_code';
        if ($status === 403 && preg_match('#^(store|api/admin)(/|$)#', $path)) return 'not_allowed';
        // every other refused try: noted only (files browsers ask for on their own are not tries)
        if ($status === 404) return preg_match('#(^|/)(favicon[^/]*|apple-touch-icon[^/]*|\.well-known/.*|[^/]+\.map)$#', $path) ? null : 'not_found';
        if ($status === 422) return 'rejected_input';
        if ($status === 401 || $status === 403) return 'refused';
        if ($status === 405) return 'wrong_method';
        if (in_array($status, [400, 413, 415], true)) return 'bad_request';

        return null;
    }
}
