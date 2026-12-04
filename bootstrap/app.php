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
        /*
         * Mendaftarkan nama pendek untuk kelas middleware.
         *
         * Tanpa ini, rute harus ditulis dengan nama kelas lengkapnya:
         *
         *     ->middleware(\App\Http\Middleware\RoleMiddleware::class . ':admin')
         *
         * Dengan alias, cukup ->middleware('role:admin'). Alias 'auth',
         * 'guest', dan 'throttle' yang kita pakai di Tahap 7A sudah
         * didaftarkan Laravel sendiri dengan cara yang persis sama — kita
         * cuma menambah satu ke daftar yang sudah ada.
         *
         * Perhatikan: alias() MENAMBAH, bukan mengganti. Alias bawaan tetap
         * utuh.
         */
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
