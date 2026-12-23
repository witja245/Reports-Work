{{-- Форма входа в отчёты. Используется LoginController@showLoginForm. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — КИТ Финанс · Отчёты</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(160deg,#200f27 0%,#2e153a 55%,#1c2a43 100%);font:14px Arial,sans-serif;color:#fff}
.card{background:#2e153a;border:1px solid #3b2e42;border-radius:12px;padding:40px 36px;width:380px;box-shadow:0 24px 70px #0d051166}
.brand{display:flex;align-items:baseline;gap:8px;margin-bottom:4px}
.brand .name{font-size:22px;font-weight:700;color:#fff;letter-spacing:.2px}
.brand .dot{width:9px;height:9px;border-radius:50%;background:#cd2071}
.sub{color:#b9a8c4;font-size:13px;margin:0 0 24px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#c6b6d4;margin:16px 0}
input{font:inherit;border:1px solid #3b2e42;border-radius:7px;padding:12px 14px;background:#200f27;color:#fff}
input:focus{outline:none;border-color:#cd2071;box-shadow:0 0 0 3px #cd207133}
button{font:inherit;width:100%;margin-top:12px;border:0;border-radius:7px;padding:13px;background:#cd2071;color:#fff;font-weight:700;cursor:pointer;transition:background .15s}
button:hover{background:#94005f}
.errmsg{background:#3a1f1f;border:1px solid #7a2f2f;color:#ff9c9c;border-radius:7px;padding:10px 12px;margin-bottom:8px;font-size:13px}
.foot{margin-top:22px;text-align:center;color:#8d8d9f;font-size:11px}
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
