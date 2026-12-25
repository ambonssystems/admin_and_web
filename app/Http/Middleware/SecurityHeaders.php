<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // The partner form needs live camera (selfie) and location; the POS and stock pages scan barcodes; everything else stays blocked.
        $response->headers->set('Permissions-Policy', $request->is('become-a-partner') ? 'camera=(self), microphone=(), geolocation=(self)'
            : ($request->is('store/billing', 'store/stock') ? 'camera=(self), microphone=(), geolocation=()' : 'camera=(), microphone=(), geolocation=()'));

        // Scripts only from this site and the analytics hosts; no plugins, no foreign frames or form targets. Uploaded demo sites bring their own stricter sandbox CSP.
        if (!$response->headers->has('Content-Security-Policy')) {
            $dev = app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://[::1]:* ws://localhost:*' : '';
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://www.clarity.ms https://www.google-analytics.com" . $dev,
                "style-src 'self' 'unsafe-inline'" . $dev,
                "img-src 'self' data: blob: https:",
                "font-src 'self' data:",
                "connect-src 'self' https:" . $dev,
                "media-src 'self' blob: https:",
                "frame-src 'self' https://www.googletagmanager.com https://www.google.com",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
            ]));
        }

        // Private areas are kept out of search with a header (not robots.txt, which would list their paths).
        if ($request->is('admin', 'admin/*', 'api/*', 'login', 'login/*', 'signup', 'signup/*', 'store/*', 'partner/*', 'become-a-partner', 'become-a-partner/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}

