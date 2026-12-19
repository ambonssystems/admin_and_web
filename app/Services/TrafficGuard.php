<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tells real people from bots / VPN traffic. Bots and VPN visits go to waste_leads, never to visitors or events.
 * Pre-consent only server-side facts are used (user agent, IP range). Client signals (automation flags, time zone,
 * interaction) are sent only after the visitor accepted the cookie notice.
 * VPN/datacenter IP lists: plain-text CIDR files in storage/app/netlists/*.txt (one per line, # comments). No file = no IP-range check.
 */
class TrafficGuard
{
    private const BOT_UA = '/bot\b|crawl|spider|slurp|facebookexternalhit|bingpreview|headless|phantomjs|lighthouse|pagespeed|gtmetrix|curl\/|wget|python-requests|python-urllib|aiohttp|httpx|go-http-client|java\/|okhttp|libwww|scrapy|node-fetch|axios|postman|uptime|monitor|ahrefs|semrush|mj12|dotbot|petalbot|bytespider|gptbot|claudebot|perplexitybot|ccbot|ia_archiver|selenium|puppeteer|playwright/i';
    private const AUTOMATION = ['webdriver', 'headless', 'nolang', 'nochrome', 'zerosize', 'phantom', 'selenium'];

    /** @return array{kind:string,reasons:array<int,string>} kind = human | bot | vpn */
    public static function check(Request $request, array $d, array $geo = []): array
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match(self::BOT_UA, $ua)) return ['kind' => 'bot', 'reasons' => [$ua === '' ? 'empty user agent' : 'crawler user agent']];

        $consent = !empty($d['consent']);
        if ($consent && is_array($d['bs'] ?? null)) {
            $signs = array_values(array_intersect(array_map('strval', $d['bs']), self::AUTOMATION));
            if ($signs) return ['kind' => 'bot', 'reasons' => ['automation: ' . implode(', ', $signs)]];
        }

        $score = 0; $why = [];
        if (self::inNetList($request->ip())) { $score += 3; $why[] = 'datacenter/VPN IP range'; }
        $iso = $geo['iso'] ?? null;
        if ($consent && $iso) {
            $tzCountry = self::tzCountry((string) ($d['tz'] ?? ''));
            if ($tzCountry && $tzCountry !== $iso) { $score += 2; $why[] = "time zone {$d['tz']} does not match IP country $iso"; }
            if (preg_match('/^[a-z]{2,3}[-_]([A-Za-z]{2})$/', (string) ($d['language'] ?? ''), $m) && strtoupper($m[1]) !== $iso) { $score += 1; $why[] = "language {$d['language']} does not match IP country $iso"; }
        }

        return ['kind' => $score >= 2 ? 'vpn' : 'human', 'reasons' => $score >= 2 ? $why : []];
    }

    public static function tzCountry(string $tz): ?string
    {
        if ($tz === '' || strlen($tz) > 64) return null;
        $tz = ['Asia/Calcutta' => 'Asia/Kolkata', 'Asia/Katmandu' => 'Asia/Kathmandu', 'Asia/Saigon' => 'Asia/Ho_Chi_Minh', 'Asia/Rangoon' => 'Asia/Yangon', 'Asia/Dacca' => 'Asia/Dhaka'][$tz] ?? $tz; // old names some browsers still report
        try {
            $c = (new \DateTimeZone($tz))->getLocation()['country_code'] ?? '??';

            return $c === '??' ? null : $c;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function inNetList(?string $ip): bool
    {
        static $nets = null;
        if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        if ($nets === null) {
            $nets = [];
            foreach (glob(storage_path('app/netlists/*.txt')) ?: [] as $f) {
                foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim(explode('#', $line)[0]);
                    if ($line === '') continue;
                    [$base, $bits] = array_pad(explode('/', $line, 2), 2, null);
                    $bin = @inet_pton($base);
                    if ($bin !== false) $nets[] = [$bin, (int) ($bits ?? strlen($bin) * 8)];
                }
            }
        }
        $bin = inet_pton($ip);
        foreach ($nets as [$net, $bits]) {
            if (strlen($net) !== strlen($bin)) continue;
            $full = intdiv($bits, 8); $rest = $bits % 8;
            if (substr($net, 0, $full) !== substr($bin, 0, $full)) continue;
            if ($rest === 0 || ((ord($net[$full]) ^ ord($bin[$full])) >> (8 - $rest)) === 0) return true;
        }

        return false;
    }

    /** Keep a bot/VPN hit in waste_leads (page views and form submits only, repeats within 10 s ignored). */
    public static function toWaste(Request $request, array $d, array $g, array $geo = [], string $sourceType = 'visit', ?string $message = null): void
    {
        $type = (string) ($d['event_type'] ?? 'pageview');
        if ($sourceType === 'visit' && !in_array($type, ['pageview', 'form_submit'], true)) return;
        $consent = !empty($d['consent']);
        $sid = isset($d['session_id']) ? substr((string) $d['session_id'], 0, 80) : null;
        $page = substr((string) ($d['page_url'] ?? $request->path()), 0, 500);
        if ($sourceType === 'visit' && !Cache::add('waste:' . sha1($request->ip() . $request->userAgent() . $page . $type), 1, 10)) return;
        DB::table('waste_leads')->insert([
            'source_type' => $sourceType, 'kind' => $g['kind'], 'reasons' => substr(implode('; ', $g['reasons']), 0, 255),
            'session_id' => $sid, 'visitor_id' => $consent ? VisitorTracker::cleanId($d['visitor_id'] ?? null) : null,
            'event_type' => $type, 'page_url' => $page, 'referrer' => isset($d['referrer']) ? substr((string) $d['referrer'], 0, 500) : null,
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'ip_address' => ($g['kind'] === 'bot' || $consent) ? $request->ip() : null,
            'country' => $geo['country'] ?? null, 'city' => $geo['city'] ?? null,
            'message' => $message ? substr($message, 0, 2000) : null, 'consent' => $consent, 'created_at' => now(),
        ]);
    }

    /** A consented session that left within 15 s without any mouse, scroll, touch or key = bot: move its rows to waste_leads. */
    public static function demoteSession(Request $request, string $sessionId, ?string $vid, array $geo): void
    {
        if ($vid && DB::table('visitors')->where('visitor_id', $vid)->where('has_lead', true)->exists()) return;
        $rows = AnalyticsEvent::where('session_id', $sessionId)->orderBy('id')->get();
        if ($rows->isEmpty() || $rows->contains(fn ($e) => in_array($e->event_type, ['click', 'form_submit'], true))) return;
        foreach ($rows->where('event_type', 'pageview') as $e) {
            DB::table('waste_leads')->insert([
                'source_type' => 'visit', 'kind' => 'bot', 'reasons' => 'no mouse, scroll or touch before leaving', 'session_id' => $sessionId, 'visitor_id' => $e->visitor_id,
                'event_type' => 'pageview', 'page_url' => $e->page_url, 'referrer' => $e->referrer, 'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'ip_address' => $e->ip_address, 'country' => $e->country, 'city' => $e->city, 'consent' => true, 'created_at' => $e->created_at,
            ]);
        }
        AnalyticsEvent::where('session_id', $sessionId)->delete();
        if ($vid) {
            if (AnalyticsEvent::where('visitor_id', $vid)->exists()) DB::table('visitors')->where('visitor_id', $vid)->where('visits', '>', 1)->decrement('visits');
            else DB::table('visitors')->where('visitor_id', $vid)->delete();
        }
    }
}
