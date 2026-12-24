<?php

namespace App\Http\Middleware;

use App\Services\Security;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Turns blocked addresses away, and notes the requests that look like an attack. */
class GuardRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Security::blocked((string) $request->ip())) return response('Access blocked.', 403, ['Content-Type' => 'text/plain']);
        $response = $next($request);
        if ($kind = Security::classify($request, $response->getStatusCode())) Security::log($request, $kind);

        return $response;
    }
}
