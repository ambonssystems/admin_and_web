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
        $path = ltrim($request->path(), '/');
        $prefix = '';
        if ($path === 'websites' && ($check = config('app.site_index_host')) && preg_replace('/^www\./', '', strtolower($request->getHost())) === $check) {
            return response()->view('website.all-sites', ['stores' => Tenancy::openStores()])->header('X-Robots-Tag', 'noindex, nofollow');
        }
        $label = Tenancy::label($request->getHost());
        if ($label !== null) {                                              // <name>.<base domain>
            $store = Tenancy::store($label);
        } elseif (preg_match('#^s/([a-z0-9-]+)(?:/(.*))?$#', $path, $m)) {   // <base domain>/s/<name>: no session or cookies here either
            $store = Tenancy::store($m[1]);
            [$prefix, $path] = ['/s/' . $m[1], $m[2] ?? ''];
        } elseif ($store = Tenancy::byDomain($request->getHost())) {         // the store's own domain
            if (!$store->can('custom_domain')) return $next($request);
        } else {
            return $next($request);
        }

        if ($store) {
            // <store address>/admin (or the owner's own word): this store's login, shown at that address
            if ($path === ($store->admin_slug ?: 'admin') && $request->isMethod('GET')) {
                $r = $request->duplicate(server: ['REQUEST_URI' => '/store/owner-login'] + $request->server->all());
                $r->attributes->set('admin_store', $store);

                return $next($r);
            }
            // on the store's own host the panel runs there too, and only this store may log in
            if ($prefix === '' && preg_match('#^(store/|login/(code|verify)$|partner/logout$|media/person/)#', $path)) {
                $request->attributes->set('admin_store', $store);

                return $next($request);
            }
            if ($prefix === '' && $path === 'login') return redirect('/');
        }

        $gate = $request->isMethod('POST') && in_array($path, ['licence/code', 'licence/verify'], true);
        abort_unless($store && ($gate || in_array($request->method(), ['GET', 'HEAD'], true)), 404);
        $request->attributes->set('store_prefix', $prefix);

        return app(DemoServeController::class)->tenant($request, $store, $path);
    }
}
