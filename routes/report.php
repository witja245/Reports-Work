<?php

use App\Http\Controllers\LkUsersReportController;
use Illuminate\Support\Facades\Route;

/*
 * Маршруты отчёта по пользователям ЛК.
 *
 * Файл подключается из routes/web.php через require __DIR__.'/report.php'.
 * Все маршруты закрыты middleware 'auth' — доступ только после входа.
 */
Route::middleware('auth')->prefix('reports/lk-users')->group(function () {
    // Страница отчёта (HTML).
    Route::get('/', [LkUsersReportController::class, 'index'])->name('reports.lk-users');
    // Данные отчёта в JSON (забирает фронтенд).
    Route::get('/data', [LkUsersReportController::class, 'data'])->name('reports.lk-users.data');
    // Страница диагностики соединений с ЛК и Битрикс24 — только для администраторов.
    Route::get('/probe', [LkUsersReportController::class, 'probe'])->middleware('admin')->name('reports.lk-users.probe');
});
