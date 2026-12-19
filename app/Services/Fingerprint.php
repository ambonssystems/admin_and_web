<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Device fingerprint of a consented visitor: signal codes, the stable hash and the cookie-loss recovery. */
class Fingerprint
{
    /** Display order. COLORDEPTH is shown as "COLOR DEPTH". */
    public const CODES = ['GPU', 'WEBGL', 'TZ', 'LANG', 'PLUG', 'DPR', 'CPU', 'RAM', 'TOUCH', 'DNT', 'MATH', 'MEDIA', 'CODEC', 'BATTERY', 'MOTION', 'COLORDEPTH', 'FONT', 'AUDIO', 'CANVAS', 'UA', 'PLAT', 'VEND', 'LS', 'SS', 'IDB', 'WRKR', 'RTC', 'SPCH', 'PERM', 'HDR', 'CONTRAST', 'INVR', 'FORCED', 'PDF', 'KBD', 'NET', 'EMOJI'];

    /** Only signals that stay the same between visits go into the hash (zoom, battery, network, prefs and permissions do not). */
    private const STABLE = ['GPU', 'WEBGL', 'TZ', 'LANG', 'PLUG', 'CPU', 'RAM', 'TOUCH', 'MATH', 'CODEC', 'COLORDEPTH', 'FONT', 'AUDIO', 'CANVAS', 'UA', 'PLAT', 'VEND', 'EMOJI', 'HDR'];

    public static function hash(array $sig): string
    {
        return hash('sha256', implode('|', array_map(fn ($c) => $c . '=' . ($sig[$c] ?? ''), self::STABLE)));
    }

    /** Cookie id wins when we already know it; otherwise a matching fingerprint gives back the old visitor id. */
    public static function resolve(?string $cookieVid, array $sig): string
    {
        $h = self::hash($sig);
        $row = DB::table('visitor_fingerprints')->where('fp_hash', $h)->first();
        $known = $cookieVid && DB::table('visitors')->where('visitor_id', $cookieVid)->exists();
        $vid = $known ? $cookieVid : ($row->visitor_id ?? $cookieVid ?? bin2hex(random_bytes(12)));
        $now = now();
        if ($row) {
            DB::table('visitor_fingerprints')->where('id', $row->id)->update(['signals' => json_encode($sig), 'updated_at' => $now]);
        } elseif (!DB::table('visitor_fingerprints')->where('visitor_id', $vid)->exists()) {
            DB::table('visitor_fingerprints')->insert(['fp_hash' => $h, 'visitor_id' => $vid, 'signals' => json_encode($sig), 'created_at' => $now, 'updated_at' => $now]);
        }

        return $vid;
    }
}
