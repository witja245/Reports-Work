<?php

namespace App\Providers;

use App\Services\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов приложения.
     *
     * Settings регистрируется как singleton, чтобы кеш настроек жил
     * в пределах одного запроса.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    /**
     * Запуск приложения.
     */
    public function boot(): void
    {
        // Глобальный HTTP-прокси для исходящих запросов (если задан APP_HTTP_PROXY).
        if ($proxy = config('services.http_proxy')) {
            Http::globalOptions(['proxy' => $proxy]);
        }
    }
}
