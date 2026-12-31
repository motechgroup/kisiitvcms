<?php

use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureNewsroomStaff;
use App\Http\Middleware\SecurityShieldMiddleware;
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
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityShieldMiddleware::class);

        $middleware->alias([
            'staff' => EnsureNewsroomStaff::class,
            'admin' => EnsureAdminRole::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'donations/webhook/*',
            'sod/webhook/*',
            'paystack/webhook',
            'mpesa/checkout/callback',
            'payhero/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
