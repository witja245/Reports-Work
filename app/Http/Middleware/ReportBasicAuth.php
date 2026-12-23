<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** В отчёте персональные данные: без логина и пароля страница закрыта. */
class ReportBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('report.user');
        $password = (string) config('report.password');

        if ($user === '' || $password === '') {
            abort(503, 'Задайте REPORT_USER и REPORT_PASSWORD в .env');
        }

        if (!hash_equals($user, (string) $request->getUser()) || !hash_equals($password, (string) $request->getPassword())) {
            return response('Требуется авторизация', 401, ['WWW-Authenticate' => 'Basic realm="Reports"']);
        }

        return $next($request);
    }
}
