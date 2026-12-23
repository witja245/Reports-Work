<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Вход и выход для доступа к отчётам.
 *
 * Обычная сессионная авторизация по таблице users.
 * Пользователи заводятся командой report:make-user.
 */
class LoginController extends Controller
{
    /** Форма входа (email + пароль). */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /** Попытка входа по email и паролю. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Auth::attempt сам сверит пароль с хешем в БД (каст 'hashed' у модели User).
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Защита от фиксации сессии: выдаём новый ID сессии после входа.
            $request->session()->regenerate();

            // Возврат туда, куда пользователь изначально пытался попасть.
            return redirect()->intended(route('reports.lk-users'));
        }

        // Неверные данные — назад на форму с сообщением и сохранённым email.
        return back()
            ->withErrors(['email' => 'Неверный логин или пароль.'])
            ->onlyInput('email');
    }

    /** Выход. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        // Полностью сбрасываем сессию и её токен.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
