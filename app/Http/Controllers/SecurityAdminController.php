<?php

namespace App\Http\Controllers;

use App\Services\Security;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Admin > Security and Admin > Scaling. The routes sit behind the admin session. */
class SecurityAdminController extends Controller
{
    private function guard(Request $r): void
    {
        abort_unless($r->session()->get('ambons_admin_logged_in', false), 401);
    }

    public function index(Request $request): JsonResponse
    {
        $this->guard($request);
        $f = $request->validate(['kind' => ['nullable', 'in:' . implode(',', Security::KINDS)], 'days' => ['nullable', 'in:1,7,30']]);
        $stores = DB::table('stores')->pluck('store_name', 'id');

        return response()->json([
            'your_ip' => $request->ip(),
            'today' => DB::table('security_events')->where('created_at', '>', now()->subDay())->count(),
            // the same address doing the same thing is one line with a count
            'events' => DB::table('security_events')->where('created_at', '>', now()->subDays((int) ($f['days'] ?? 7)))
                ->when($f['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
                ->selectRaw('ip, kind, path, store_id, count(*) as n, max(created_at) as created_at, max(agent) as agent')
                ->groupBy('ip', 'kind', 'path', 'store_id')->orderByDesc('created_at')->limit(100)->get()
                ->map(fn ($e) => (array) $e + ['store' => $stores[$e->store_id] ?? null]),
            'blocked' => DB::table('blocked_ips')->where(fn ($q) => $q->whereNull('until')->orWhere('until', '>', now()))->orderByDesc('id')->get(),
            'resets' => \App\Services\StoreAuth::report((int) ($f['days'] ?? 7)),
        ]);
    }

    /** The small notice at the bottom of every admin page: attack-like tries of the last day. */
    public function summary(Request $request): JsonResponse
    {
        $this->guard($request);
        $q = DB::table('security_events')->where('created_at', '>', now()->subDay())->whereIn('kind', Security::ATTACKS);

        return response()->json(['count' => (clone $q)->count(), 'last' => (int) $q->max('id'),
            'blocked' => DB::table('blocked_ips')->where(fn ($q) => $q->whereNull('until')->orWhere('until', '>', now()))->count()]);
    }

    public function block(Request $request): JsonResponse
    {
        $this->guard($request);
        $d = $request->validate(['ip' => ['required', 'ip']]);
        if ($d['ip'] === $request->ip()) return response()->json(['message' => 'That is your own address. Blocking it would lock you out.'], 422);
        Security::block($d['ip'], 'Blocked by admin');

        return response()->json(['ok' => true]);
    }

    public function unblock(Request $request, int $id): JsonResponse
    {
        $this->guard($request);
        DB::table('blocked_ips')->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    /** How full the system is, and what to do about it. */
    public function health(Request $request): JsonResponse
    {
        $this->guard($request);
        $mb = fn (int $b) => round($b / 1048576, 1);
        $size = fn (string $dir) => is_dir($dir) ? $mb((int) collect(File::allFiles($dir, true))->sum(fn ($f) => $f->getSize())) : 0;
        $db = DB::getDriverName() === 'mysql' ? $mb((int) DB::table('information_schema.tables')->where('table_schema', DB::getDatabaseName())->sum(DB::raw('data_length + index_length'))) : null;
        $free = @disk_free_space(base_path());
        $tables = [];
        foreach (['stores' => 'Stores', 'store_products' => 'Medicines', 'visitors' => 'Visitors', 'analytics_events' => 'Page events', 'security_events' => 'Security events', 'sessions' => 'Open sessions', 'jobs' => 'Jobs waiting', 'failed_jobs' => 'Failed jobs'] as $t => $label) {
            if (\Illuminate\Support\Facades\Schema::hasTable($t)) $tables[$label] = DB::table($t)->count();
        }
        $logs = $size(storage_path('logs'));
        $advice = array_values(array_filter([
            config('app.debug') && app()->isProduction() ? 'Debug mode is on. Set APP_DEBUG=false in .env.' : null,
            config('cache.default') === 'database' ? 'Cache is kept in the database. On a bigger server move it to Redis.' : null,
            config('queue.default') === 'sync' ? 'Emails are sent while the visitor waits. Use a queue.' : null,
            ($tables['Failed jobs'] ?? 0) > 0 ? 'Some background jobs failed. Check the logs.' : null,
            $logs > 100 ? 'Log files are over 100 MB. Clear old logs.' : null,
            ($tables['Page events'] ?? 0) > 500000 ? 'Page events are over 5 lakh. Delete old ones.' : null,
            $db !== null && $db > 1500 ? 'The database is over 1.5 GB. Plan a bigger hosting plan.' : null,
        ]));

        return response()->json([
            'numbers' => array_filter(['Database (MB)' => $db, 'Private files (MB)' => $size(storage_path('app/private')), 'Public uploads (MB)' => $size(public_path('uploads')), 'Log files (MB)' => $logs, 'Disk free (GB)' => $free ? round($free / 1073741824, 1) : null], fn ($v) => $v !== null),
            'rows' => $tables,
            'setup' => ['PHP' => PHP_VERSION, 'Memory limit' => ini_get('memory_limit'), 'Upload limit' => ini_get('upload_max_filesize'), 'Cache' => config('cache.default'), 'Queue' => config('queue.default'), 'Sessions' => config('session.driver')],
            'advice' => $advice,
        ]);
    }

    /** Only throw-away records: old security events, used login codes, dead sessions. */
    public function clean(Request $request): JsonResponse
    {
        $this->guard($request);
        $n = DB::table('security_events')->where('created_at', '<', now()->subDays(90))->delete()
            + DB::table('store_auth_events')->where('created_at', '<', now()->subDays(90))->delete()
            + DB::table('partner_otps')->where('created_at', '<', now()->subDays(7))->delete()
            + DB::table('sessions')->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->timestamp)->delete();

        return response()->json(['removed' => $n]);
    }
}
