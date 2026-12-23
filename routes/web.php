<?php

use App\Http\Controllers\Auth\BitrixSsoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Корневая страница: авторизованных — сразу в отчёт, остальных — на вход.
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('reports.lk-users')
        : redirect()->route('login');
});

// Вход и выход. Имя 'login' обязательно: на него редиректит middleware auth.
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// SSO-вход: обработчик локального приложения Битрикс24.
// Битрикс24 открывает его POST-запросом (без CSRF-токена), прямой GET — фолбэк на форму входа.
Route::match(['get', 'post'], '/bitrix-app', [BitrixSsoController::class, 'entry'])->name('bitrix-app.entry');

// Настройки (ключи/токены/вебхук) — только для администраторов.
Route::middleware(['auth', 'admin'])->prefix('settings')->group(function () {
    Route::get('/', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::post('/', [SettingsController::class, 'update'])->name('settings.update');
});

// Маршруты отчёта (внутри закрыты middleware auth).
require __DIR__.'/report.php';
