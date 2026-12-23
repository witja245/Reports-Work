{{-- Форма входа в отчёты. Используется LoginController@showLoginForm. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — КИТ Финанс · Отчёты</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(160deg,#0e2b47 0%,#143a5e 55%,#1c5da8 100%);font:14px Arial,sans-serif;color:#22313f}
.card{background:#fff;border-radius:12px;padding:40px 36px;width:380px;box-shadow:0 24px 70px #06172666}
.brand{display:flex;align-items:baseline;gap:8px;margin-bottom:4px}
.brand .name{font-size:22px;font-weight:700;color:#143a5e;letter-spacing:.2px}
.brand .dot{width:9px;height:9px;border-radius:50%;background:#e63312}
.sub{color:#6e7c8a;font-size:13px;margin:0 0 24px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#516173;margin:16px 0}
input{font:inherit;border:1px solid #cbd6e0;border-radius:7px;padding:12px 14px;background:#fff;color:#22313f}
input:focus{outline:none;border-color:#1c5da8;box-shadow:0 0 0 3px #1c5da81a}
button{font:inherit;width:100%;margin-top:12px;border:0;border-radius:7px;padding:13px;background:#e63312;color:#fff;font-weight:700;cursor:pointer;transition:background .15s}
button:hover{background:#c92a0f}
.errmsg{background:#fdeaea;border:1px solid #f0b6b6;color:#b02a2a;border-radius:7px;padding:10px 12px;margin-bottom:8px;font-size:13px}
.foot{margin-top:22px;text-align:center;color:#9aa7b3;font-size:11px}
</style>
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
        <input type="password" name="password" required>
    </label>
    <button type="submit">Войти</button>
    <div class="foot">Доступ только для сотрудников</div>
</form>
</body>
</html>
