<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['feature' => \App\Http\Middleware\RequireFeature::class]);
        $middleware->prepend(\App\Http\Middleware\TenantSubdomain::class);
        $middleware->prepend(\App\Http\Middleware\GuardRequests::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\SeoHead::class, \App\Http\Middleware\EnsurePartnerConsent::class, \App\Http\Middleware\SupportSession::class]);
        $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: \App\Http\Middleware\RequireAdmin::class);
        $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: \App\Http\Middleware\RequireStaff::class);
        $middleware->validateCsrfTokens(except: [
            'api/track',
            'api/webhook/whatsapp',
            'api/webhook/email',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
