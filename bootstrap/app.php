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
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\EnsureFeaturePermission::class,
            'student.access' => \App\Http\Middleware\EnsureStudentAccess::class,
        ]);

        // Payment + Telegram webhooks are called by third parties (no session,
        // no CSRF token). They are verified server-side instead.
        $middleware->validateCsrfTokens(except: [
            'tuition/webhooks/*',
            'telegram/webhook/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
