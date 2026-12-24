<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * First-party visitor tracking. Cookies/ids are used only when the visitor consented;
 * otherwise events are stored anonymously (no visitor id, no IP).
 * GeoIP is a LOCAL .mmdb file in storage/app/geoip (IPs never leave the server).
 */
class VisitorTracker
{
    public const TYPES = ['pageview', 'click', 'page_exit', 'form_start', 'form_submit', 'section_view'];

    public static function cleanId(?string $id): ?string
    {
        return $id && preg_match('/^[A-Za-z0-9_-]{10,64}$/', $id) ? $id : null;
    }

    /** Visitor id from the first-party cookie (read raw: it is not an encrypted Laravel cookie). */
    public static function cookieId(): ?string
    {
        return self::cleanId($_COOKIE['amb_vid'] ?? null);
    }

    /** Ambons' own browsing: a local address, a signed-in admin (or a browser an admin used), or a test store. */
    public static function isOwn(Request $request): bool
    {
        if (!filter_var($request->ip(), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return true;
        if ($request->cookie('amb_team')) return true;
        if (!$request->hasSession()) return false;
        if ($request->session()->get('ambons_admin_logged_in') || $request->session()->get('test_user_id')) return true;
        $store = $request->session()->get('store_id');

        return $store && \App\Models\Store::whereKey($store)->where('email', 'like', '%.test')->exists();
    }

    public static function geoReady(): bool
    {
        return (bool) glob(storage_path('app/geoip/*.mmdb'));
    }

    public static function geo(?string $ip): array
    {
        $none = ['city' => null, 'region' => null, 'country' => null, 'iso' => null];
        $file = collect(glob(storage_path('app/geoip/*.mmdb')) ?: [])->first();
        if (!$ip || !$file || !class_exists(\GeoIp2\Database\Reader::class)) return $none;
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $none;
        try {
            $r = (new \GeoIp2\Database\Reader($file))->city($ip);

            return ['city' => $r->city->name, 'region' => $r->mostSpecificSubdivision->name, 'country' => $r->country->name, 'iso' => $r->country->isoCode];
        } catch (\Throwable) {
            return $none;
        }
    }

    public static function parseUa(string $ua): array
    {
        $device = preg_match('/ipad|tablet/i', $ua) ? 'Tablet' : (preg_match('/mobile|android|iphone/i', $ua) ? 'Mobile' : 'Desktop');
        $os = match (true) {
            (bool) preg_match('/windows/i', $ua) => 'Windows',
            (bool) preg_match('/iphone|ipad|ios/i', $ua) => 'iOS',
            (bool) preg_match('/android/i', $ua) => 'Android',
            (bool) preg_match('/mac os/i', $ua) => 'macOS',
            (bool) preg_match('/linux/i', $ua) => 'Linux',
            default => 'Other',
        };
        $browser = match (true) {
            (bool) preg_match('/edg\//i', $ua) => 'Edge',
            (bool) preg_match('/opr\/|opera/i', $ua) => 'Opera',
            (bool) preg_match('/chrome|crios/i', $ua) => 'Chrome',
            (bool) preg_match('/firefox|fxios/i', $ua) => 'Firefox',
            (bool) preg_match('/safari/i', $ua) => 'Safari',
            default => 'Other',
        };

        return ['device' => $device, 'os' => $os, 'browser' => $browser];
    }

    /** One page view = one row: drop an identical view from the same browser within 10 seconds (reload, bfcache, double script). */
    private static function isDuplicateView(Request $request, array $d): bool
    {
        if (($d['event_type'] ?? 'pageview') !== 'pageview') return false;
        $key = 'pv:' . sha1($request->ip() . '|' . $request->userAgent() . '|' . ($d['visitor_id'] ?? '') . '|' . ($d['page_url'] ?? '/'));

        return !\Illuminate\Support\Facades\Cache::add($key, 1, 10);
    }

    public static function record(Request $request, array $d): ?AnalyticsEvent
    {
        $geo = self::geo($request->ip());
        $g = TrafficGuard::check($request, $d, $geo);
        if ($g['kind'] !== 'human') { TrafficGuard::toWaste($request, $d, $g, $geo); return null; }
        $consent = !empty($d['consent']);
        $vid = $consent ? self::cleanId($d['visitor_id'] ?? null) : null;
        if (($d['event_type'] ?? '') === 'page_exit' && $consent && ($d['interacted'] ?? null) === false && (int) ($d['duration'] ?? 99) <= 15 && !empty($d['session_id'])) {
            TrafficGuard::demoteSession($request, substr((string) $d['session_id'], 0, 80), $vid, $geo);
            return null;
        }
        if (self::isDuplicateView($request, $d)) return null;
        $ua = self::parseUa((string) $request->userAgent());
        $s = fn ($k, $n) => isset($d[$k]) && $d[$k] !== '' ? substr((string) $d[$k], 0, $n) : null;
        $type = in_array($d['event_type'] ?? '', self::TYPES, true) ? $d['event_type'] : 'pageview';
        $sessionId = substr((string) ($d['session_id'] ?? bin2hex(random_bytes(8))), 0, 80);
        $level = in_array($d['consent_level'] ?? '', ['all', 'default'], true) ? $d['consent_level'] : null;
        $isLocal = !filter_var($request->ip(), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $newSession = $vid && !AnalyticsEvent::where('visitor_id', $vid)->where('session_id', $sessionId)->exists();

        $ev = AnalyticsEvent::create([
            'session_id' => $sessionId,
            'visitor_id' => $vid,
            'consent' => $consent,
            'event_type' => $type,
            'element_name' => $s('element_name', 80),
            'target' => $s('target', 500),
            'page_url' => $s('page_url', 500) ?? '/',
            'referrer' => $s('referrer', 500),
            'utm_source' => $s('utm_source', 120) ?? 'direct',
            'utm_medium' => $s('utm_medium', 120),
            'utm_campaign' => $s('utm_campaign', 120),
            'ip_address' => $consent ? $request->ip() : null,
            'city' => $geo['city'] ?: ($isLocal ? 'Local' : null),
            'consent_level' => $consent ? $level : null,
            'region' => $geo['region'],
            'country' => $geo['country'],
            'device' => $ua['device'],
            'os' => $ua['os'],
            'browser' => $ua['browser'],
            'screen' => $s('screen', 20),
            'language' => $s('language', 20),
            'duration' => isset($d['duration']) ? max(0, min(86400, (int) $d['duration'])) : null,
            'scroll_depth' => isset($d['scroll_depth']) ? max(0, min(100, (int) $d['scroll_depth'])) : null,
            'created_at' => now(),
        ]);

        if ($vid) {
            $own = self::isOwn($request);
            $v = DB::table('visitors')->where('visitor_id', $vid)->first();
            if (!$v) {
                DB::table('visitors')->insert([
                    'visitor_id' => $vid, 'is_own' => $own, 'first_seen' => now(), 'last_seen' => now(), 'visits' => 1,
                    'city' => $geo['city'] ?: ($isLocal ? 'Local' : null), 'region' => $geo['region'], 'country' => $geo['country'], 'consent_level' => $level,
                    'device_type' => $ua['device'], 'os' => $ua['os'], 'browser' => $ua['browser'],
                    'screen' => $s('screen', 20), 'language' => $s('language', 20),
                    'landing_page' => $ev->page_url, 'first_referrer' => $ev->referrer,
                    'utm_source' => $ev->utm_source, 'utm_medium' => $ev->utm_medium, 'utm_campaign' => $ev->utm_campaign,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                DB::table('visitors')->where('visitor_id', $vid)->update([
                    'last_seen' => now(), 'updated_at' => now(), 'is_own' => $own || $v->is_own, 'consent_level' => $level ?: $v->consent_level,
                    'visits' => $v->visits + ($newSession ? 1 : 0),
                    'city' => $v->city ?: $geo['city'], 'region' => $v->region ?: $geo['region'], 'country' => $v->country ?: $geo['country'],
                    'screen' => $s('screen', 20) ?: $v->screen,
                ]);
            }
        }

        return $ev;
    }

    /** Attach the visitor's whole history to a lead (partner application, chat/contact lead). */
    public static function linkLead(string $type, int $leadId, string $label): void
    {
        $vid = self::cookieId();
        if (!$vid || !DB::table('visitors')->where('visitor_id', $vid)->exists()) return;
        DB::table('visitor_leads')->insert(['visitor_id' => $vid, 'lead_type' => $type, 'lead_id' => $leadId, 'label' => substr($label, 0, 160), 'created_at' => now()]);
        DB::table('visitors')->where('visitor_id', $vid)->update(['has_lead' => true]);
    }
}
