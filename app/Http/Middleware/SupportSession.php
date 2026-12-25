<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Services\Support;
use Closure;
use Illuminate\Http\Request;

/** A support visit to a store panel lasts only while the owner's permission runs, and never touches money or the owner's own switches. */
class SupportSession
{
    private const OWNER_ONLY = ['store/pay', 'store/plan', 'store/trial', 'store/admin-address', 'store/support/*', 'store/help/permission', 'store/account', 'store/account/*'];

    public function handle(Request $request, Closure $next)
    {
        if (!$request->hasSession() || !($id = $request->session()->get('support_store'))) return $next($request);
        $store = Store::find($id);
        if (!$store || (int) $request->session()->get('store_id') !== $store->id || !Support::allowedUntil($store) || !(Support::isAdmin($request) || Support::staff($request))) {
            $request->session()->forget(['store_id', 'support_store']);
        } elseif ($request->is(...self::OWNER_ONLY)) {
            abort(403, 'Only the store owner can do this.');
        }

        return $next($request);
    }
}
