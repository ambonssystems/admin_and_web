<?php

namespace App\Http\Middleware;

use App\Services\Support;
use Closure;
use Illuminate\Http\Request;

/** 401 for anyone who is not an active support employee (checked before route-model binding shows whether an id exists). */
class RequireStaff
{
    public function handle(Request $request, Closure $next)
    {
        if (!Support::staff($request)) return response()->json(['message' => 'Unauthenticated'], 401);

        return $next($request);
    }
}
