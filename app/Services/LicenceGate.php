<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * A visitor proves an email address before licence pictures open on a store site. The store site has no session or cookies, so the
 * X-View header (which another website cannot send without permission) and a per-address limit guard these two calls.
 */
class LicenceGate
{
    public static function handle(Request $request, Store $s, string $step): JsonResponse
    {
        abort_unless($request->headers->get('X-View') === '1', 404);
        $no = fn (string $m, int $code = 422) => response()->json(['message' => $m], $code);
        $key = 'lic:' . $step . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, $step === 'code' ? 5 : 20)) return $no('Too many tries. Please wait a few minutes.', 429);
        RateLimiter::hit($key, 600);
        $who = 'store:' . $s->id;

        if ($step === 'code') {
            $email = strtolower(trim((string) $request->input('email')));
            if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return $no('Enter a valid email address.');
            if ($why = EmailGuard::problem($email, true)) return $no($why);
            $r = PartnerOtp::issue('licence', $email, $who, $request->ip(), null, $s->is_demo && PartnerOtp::testMode());

            return isset($r['error']) ? $no($r['error'], 429) : response()->json(['token' => $r['token']]);
        }

        $token = (string) $request->input('token');
        if (DB::table('partner_otps')->where('token', $token)->where('purpose', 'licence')->value('mobile') !== $who) return $no('Please ask for a new code.');
        $r = PartnerOtp::verify($token, 'licence', (string) $request->input('code'), 'store');
        if (!$r['ok']) return $no($r['error']);
        DB::table('partner_otps')->where('token', $token)->update(['consumed_at' => now()]);
        $want = (string) $request->input('want');
        DB::table('licence_views')->insert(['store_id' => $s->id, 'email' => (string) DB::table('partner_otps')->where('token', $token)->value('email'),
            'what' => preg_match('/^(drug|pharmacy|qr|p-[a-z0-9]{1,20})$/', $want) ? $want : 'certificate', 'created_at' => now(), 'updated_at' => now()]);

        $items = [];
        foreach (['drug', 'pharmacy', ...array_map(fn ($p) => 'p-' . $p['id'], $s->more_pharmacists ?? [])] as $kind) {
            if (!LicencePicture::path($s, $kind)) continue;
            [$ticket, $secret] = LicencePicture::ticket($s, $kind);
            $items[$kind] = ['url' => $request->attributes->get('store_prefix', '') . '/licence/' . $kind . '?t=' . $ticket, 'key' => $secret];
        }

        return response()->json(['items' => $items]);
    }
}
