{{-- Форма входа в отчёты. Используется LoginController@showLoginForm. --}}
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — КИТ Финанс · Отчёты</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body>
<form class="card" method="POST" action="{{ route('login.store') }}">
    @csrf
    <div class="brand"><span class="name">КИТ Финанс</span><span class="dot"></span></div>
    <p class="sub">Вход в отчёты · Личный кабинет / Битрикс24</p>

    @if ($errors->any())
        <div class="errmsg">{{ $errors->first() }}</div>
    @endif

    <label>Почта
        <input type="email" name="email" value="{{ old('email') }}" required autofocus>
    </label>
    <label>Пароль
        <span class="field">
            <input type="password" name="password" required>
            <button type="button" class="eye" onclick="toggleEye(this)" aria-label="Показать/скрыть пароль">
                <svg class="eye-on" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
        </span>
    </label>
    <button type="submit">Войти</button>
    <div class="foot">Доступ только для сотрудников</div>
</form>
<script src="{{ asset('js/toggle-password.js') }}?v={{ filemtime(public_path('js/toggle-password.js')) }}"></script>
</body>
</html>
