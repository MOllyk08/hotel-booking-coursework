<?php

use App\Http\Middleware\EnsureUserIsAdmin;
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
        // Псевдонім middleware для захисту адміністративних маршрутів.
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        // Неавторизованих користувачів перенаправляємо на сторінку входу,
        // а авторизованих — з гостьових сторінок (вхід, реєстрація) до кабінету.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isAdmin()
            ? route('admin.dashboard')
            : route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
