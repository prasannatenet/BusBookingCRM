<?php

use App\Http\Middleware\EnsureActiveDriver;
use App\Http\Middleware\EnsureUserHasRole;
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
        $middleware->validateCsrfTokens(except: ['webhooks/payments/*']);
        $middleware->redirectGuestsTo(
            static fn (Request $request): ?string => $request->expectsJson() ? null : ($request->is('driver/*') ? route('driver.login') : route('admin.login')),
        );
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'driver' => EnsureActiveDriver::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
