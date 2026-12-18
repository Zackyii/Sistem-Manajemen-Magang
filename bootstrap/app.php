<?php

use App\Http\Middleware\MahasiswaAgreementMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();
            if (! $user) {
                return route('login');
            }

            return match ($user->role) {
                'admin' => route('admin.dashboard'),
                'mentor' => route('mentor.dashboard'),
                'mahasiswa' => route('mahasiswa.dashboard'),
                default => route('login'),
            };
        });

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'agreed' => MahasiswaAgreementMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
