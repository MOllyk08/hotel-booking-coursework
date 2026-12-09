<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пропускає до адміністративних маршрутів лише користувачів з роллю admin.
 * Неавторизованих користувачів раніше перенаправляє middleware auth.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Доступ до адміністративної панелі дозволено лише адміністратору.');
        }

        return $next($request);
    }
}
