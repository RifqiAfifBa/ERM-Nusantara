<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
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
    ->withBroadcasting(__DIR__.'/../routes/channels.php')
    ->withMiddleware(function (Middleware $middleware): void {
        // Inertia dan header keamanan berlaku untuk seluruh halaman web.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            SecurityHeaders::class,
        ]);

        // Alias role dipakai pada grup route admin dan pasien.
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Tamu diarahkan ke portal yang sesuai dengan area yang dibuka.
        $middleware->redirectGuestsTo(fn (Request $request): string => match (true) {
            $request->is('admin', 'admin/*') => route('admin.login'),
            $request->is('dokter', 'dokter/*') => route('dokter.login'),
            default => route('pasien.login'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
