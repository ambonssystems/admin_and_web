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
        // The partner form needs live camera (selfie) and location; everything else stays blocked.
        $response->headers->set('Permissions-Policy', $request->is('become-a-partner') ? 'camera=(self), microphone=(), geolocation=(self)' : 'camera=(), microphone=(), geolocation=()');

        // Private areas are kept out of search with a header (not robots.txt, which would list their paths).
        if ($request->is('admin', 'admin/*', 'api/*', 'login', 'login/*', 'signup', 'signup/*', 'store/*', 'partner/*', 'become-a-partner', 'become-a-partner/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}

