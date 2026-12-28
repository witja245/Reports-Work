{{-- Страница настроек (ключи/токены/вебхук). Доступна только администратору. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Настройки — Отчёты</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#200f27;color:#fff;font:14px Arial,sans-serif}
header{background:#2e153a;border-bottom:1px solid #3b2e42;padding:16px 28px;display:flex;align-items:center;gap:12px}
header b{font-size:19px}
.tag{background:#cd2071;border-radius:20px;padding:6px 14px;color:#fff;font-size:13px;font-weight:600}
main{max-width:720px;margin:auto;padding:24px}
h1{font-size:24px;margin:0 0 6px}
p{margin:6px 0;color:#b9a8c4}
.card{background:#2e153a;border:1px solid #3b2e42;border-radius:8px;padding:18px;margin:16px 0}
.card h2{font-size:15px;margin:0 0 14px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#c6b6d4;margin:12px 0}
input{font:inherit;border:1px solid #3b2e42;border-radius:5px;padding:9px 10px;background:#200f27;color:#fff}
input:focus{outline:none;border-color:#cd2071}
.hint{color:#8d8d9f;font-size:11px}
.field{position:relative;display:block}
.field input{width:100%;padding-right:38px}
.eye{position:absolute;top:50%;right:8px;transform:translateY(-50%);background:transparent;border:0;padding:4px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#8d8d9f}
.eye:hover{color:#cd2071;background:transparent}
.eye svg{width:18px;height:18px;stroke:currentColor;fill:none;display:block}
.eye .eye-off{display:none}
.eye.revealed .eye-on{display:none}
.eye.revealed .eye-off{display:block}
button{font:inherit;border:0;border-radius:5px;padding:11px 18px;background:#cd2071;color:#fff;font-weight:bold;cursor:pointer}
button:hover{background:#94005f}
.flash{background:#1f3324;border:1px solid #2f7a43;color:#7fd69a;border-radius:5px;padding:10px 12px;margin:14px 0}
a{color:#cd2071}
.nav{margin-left:auto;display:flex;align-items:center;gap:6px}
.nav a{color:#fff;text-decoration:none;font-size:15px;padding:9px 14px;border-radius:6px}
.nav a:hover{background:#3b2e42;color:#fff}
</style>
</head>
<body>
<header><b>КИТ Финанс · Отчёты</b><span class="tag">Настройки · только администратор</span><nav class="nav"><a href="{{ route('reports.lk-users') }}">← К отчёту</a></nav><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" style="font:inherit;border:1px solid #3b2e42;border-radius:5px;padding:6px 12px;background:#2e153a;color:#fff;cursor:pointer">Выйти</button></form></header>
<main>
<h1>Настройки интеграций</h1>
<p>Ключи, токены и вебхук хранятся в базе данных. Значение в БД имеет приоритет над <code>.env</code>. Оставьте поле пустым, чтобы вернуться к значению из <code>.env</code>.</p>

@if (session('status'))
    <div class="flash">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('settings.update') }}">
    @csrf

    @php $lastGroup = null; @endphp
    @foreach ($fields as $key => $meta)
        @if ($lastGroup !== $meta['group'])
            @if ($lastGroup !== null) </div> @endif
            <div class="card"><h2>{{ $meta['group'] }}</h2>
            @php $lastGroup = $meta['group']; @endphp
        @endif

        <label>{{ $meta['label'] }}
            @if ($meta['type'] === 'password')
                <span class="field">
                    <input type="password" name="{{ str_replace('.', '_', $key) }}" value="{{ $values[$key] }}" autocomplete="off">
                    <button type="button" class="eye" onclick="toggleEye(this)" aria-label="Показать/скрыть значение">
                        <svg class="eye-on" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </span>
            @else
                <input type="text" name="{{ str_replace('.', '_', $key) }}" value="{{ $values[$key] }}" autocomplete="off">
            @endif
            @if ($env[$key] !== '' && $values[$key] === '')
                <span class="hint">Сейчас действует значение из .env.</span>
            @endif
        </label>
    @endforeach
    </div>

    <button type="submit">Сохранить</button>
</form>
{{-- Показать/скрыть значение поля пароля: переключает type у input и иконку --}}
<script>function toggleEye(btn){const i=btn.parentElement.querySelector('input');const show=i.type==='password';i.type=show?'text':'password';btn.classList.toggle('revealed',show)}</script>
</main>
</body>
</html>
