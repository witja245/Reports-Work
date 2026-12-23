<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Доступ только администраторам (users.is_admin = true).
 * Используется для страницы настроек — редактировать ключи/токены может только админ.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403, 'Требуются права администратора');

        return $next($request);
    }
}
