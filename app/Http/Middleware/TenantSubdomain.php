<?php

namespace App\Http\Middleware;

use App\Http\Controllers\DemoServeController;
use App\Services\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * <name>.<base domain>: opens only when a store with that subdomain exists and is open (it gets its own site, and nothing else of
 * Ambons: no admin, no sign-up). Any other subdomain is a plain 404. The main site and other hosts pass through untouched.
 */
class TenantSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $label = Tenancy::label($request->getHost());
        if ($label === null) return $next($request);

        $store = Tenancy::store($label);
        abort_unless($store && in_array($request->method(), ['GET', 'HEAD'], true), 404);

        return app(DemoServeController::class)->tenant($request, $store, ltrim($request->path(), '/'));
    }
}
