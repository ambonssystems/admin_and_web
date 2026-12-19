<?php

namespace App\Http\Middleware;

use App\Services\Entitlements;
use Closure;
use Illuminate\Http\Request;

/** Route::middleware('feature:custom_domain'): only stores whose plan has the feature get through. */
class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $store = Entitlements::currentStore();
        if (!$store || !$store->can($feature)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'This feature is not part of your plan.'], 403)
                : redirect()->route('store.dashboard')->with('notice', 'This feature is not part of your current plan.');
        }

        return $next($request);
    }
}
