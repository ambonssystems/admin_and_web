<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The record of store password logins and resets, and what the super admin reads from it. */
class StoreAuth
{
    public static function log(Request $request, int $storeId, string $kind): void
    {
        DB::table('store_auth_events')->insert(['store_id' => $storeId, 'kind' => $kind, 'ip' => (string) $request->ip(),
            'agent' => mb_substr((string) $request->userAgent(), 0, 190), 'created_at' => now()]);
    }

    /** One line per store and address that asked for a reset or guessed at a password: did the owner do it, or does it look like an attack? */
    public static function report(int $days): array
    {
        $names = DB::table('stores')->pluck('store_name', 'id');
        $rows = DB::table('store_auth_events')->where('created_at', '>', now()->subDays($days))->orderBy('id')->get()->groupBy(fn ($e) => $e->store_id . '|' . $e->ip);
        $out = [];
        foreach ($rows as $events) {
            $n = $events->countBy('kind');
            $e = $events->last();
            if (!isset($n['forgot']) && !isset($n['reset']) && ($n['bad_password'] ?? 0) < 5) continue;
            // had this address logged in to this store before today's trouble?
            $known = DB::table('store_auth_events')->where('store_id', $e->store_id)->where('ip', $e->ip)->whereIn('kind', ['login', 'password_set'])->where('id', '<', $events->first()->id)->exists();
            [$verdict, $risk] = match (true) {
                isset($n['reset']) => ['Real: password changed with the code from the owner\'s email, ' . ($known ? 'from a usual address' : 'from a new address'), !$known],
                ($n['bad_password'] ?? 0) >= 5 => ['Possible attack: password guessed ' . $n['bad_password'] . ' times', true],
                ($n['bad_code'] ?? 0) >= 3 || ($n['forgot'] ?? 0) >= 3 => ['Possible attack: reset asked, correct code never entered', true],
                default => ['Forgot password asked, not finished', false],
            };
            $out[] = ['store' => $names[$e->store_id] ?? '-', 'ip' => $e->ip, 'agent' => $e->agent, 'at' => $e->created_at, 'verdict' => $verdict, 'risk' => $risk];
        }

        return array_slice(array_reverse(collect($out)->sortBy('at')->values()->all()), 0, 100);
    }
}
