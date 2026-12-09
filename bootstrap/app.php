<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Paystack calls this address itself, so it cannot carry a form token (it proves who it is with a signature instead).
        $middleware->validateCsrfTokens(except: ['paystack/webhook']);

        $middleware->web(append: [
            \App\Http\Middleware\DisabledModules::class,
            \App\Http\Middleware\PreventDuplicateSubmission::class,
            \App\Http\Middleware\LogUserActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();