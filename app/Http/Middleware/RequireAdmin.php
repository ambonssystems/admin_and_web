<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 401 for anyone without an admin session, before route-model binding can reveal whether an id exists. */
class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return $next($request);
    }
}
