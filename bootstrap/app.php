<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(
            \App\Http\Middleware\ContentSecurityPolicy::class
        );
        $middleware->alias([
            'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
            'payment.check' => \App\Http\Middleware\PaymentCheck::class,
        ]);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.dashboard');
            }

            return route('login'); // website login
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
