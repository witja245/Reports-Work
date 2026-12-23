{{-- Форма входа в отчёты. Используется LoginController@showLoginForm. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — Отчёты</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f5f8;color:#233344;font:14px Arial,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
.card{background:#fff;border:1px solid #dce3e9;border-radius:10px;padding:32px;width:360px;box-shadow:0 10px 40px #00000014}
h1{font-size:22px;margin:0 0 4px}
p{margin:0 0 20px;color:#627180;font-size:13px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#516173;margin:14px 0}
input{font:inherit;border:1px solid #cbd6e0;border-radius:5px;padding:10px 12px;background:white;color:#243648}
button{font:inherit;width:100%;margin-top:10px;border:0;border-radius:5px;padding:11px;background:#087eb9;color:white;font-weight:bold;cursor:pointer}
button:hover{background:#076a9c}
.errmsg{background:#fdeaea;border:1px solid #f0b6b6;color:#b02a2a;border-radius:5px;padding:10px 12px;margin-bottom:6px;font-size:13px}
</style>
</head>
<body>
<form class="card" method="POST" action="{{ route('login.store') }}">
    @csrf
    <h1>Вход в отчёты</h1>
    <p>Личный кабинет · Битрикс24</p>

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
</form>
</body>
</html>
