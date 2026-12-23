<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Корневая страница (заглушка из стандартного скелета Laravel).
Route::get('/', function () {
    return view('welcome');
});

// Вход и выход. Имя 'login' обязательно: на него редиректит middleware auth.
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Маршруты отчёта (внутри закрыты middleware auth).
require __DIR__.'/report.php';
