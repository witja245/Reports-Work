<?php

namespace App\Providers;

use App\Services\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Глобальный HTTP-прокси для исходящих запросов (если задан APP_HTTP_PROXY).
        if ($proxy = config('services.http_proxy')) {
            Http::globalOptions(['proxy' => $proxy]);
        }
    }
}
