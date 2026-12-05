<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/admin');
        $middleware->alias([
            'rsu.permission' => \App\Http\Middleware\EnsureRsuPermission::class,
            'admin.no_cache' => \App\Http\Middleware\PreventAdminTurboCache::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetApplicationLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $messages = collect($exception->errors())->flatten()->values();
            $count = $messages->count();
            $summary = $count === 1
                ? (string) $messages->first()
                : $messages->first().' (y '.($count - 1).' error'.($count - 1 === 1 ? '' : 'es').' más)';

            return response()->json([
                'message' => $summary,
                'errors' => $exception->errors(),
            ], $exception->status);
        });
    })->create();
