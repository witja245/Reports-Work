{{-- Страница настроек (ключи/токены/вебхук). Доступна только администратору. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Настройки — Отчёты</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f9;color:#22313f;font:14px Arial,sans-serif}
header{background:#fff;border-bottom:1px solid #dce3e9;padding:16px 28px;display:flex;align-items:center;gap:12px}
header b{font-size:19px}
.tag{background:#edf1f5;border-radius:4px;padding:5px 8px;color:#526373;font-size:12px}
main{max-width:720px;margin:auto;padding:24px}
h1{font-size:24px;margin:0 0 6px}
p{margin:6px 0;color:#627180}
.card{background:#fff;border:1px solid #dce3e9;border-radius:8px;padding:18px;margin:16px 0}
.card h2{font-size:15px;margin:0 0 14px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#516173;margin:12px 0}
input{font:inherit;border:1px solid #cbd6e0;border-radius:5px;padding:9px 10px;background:white;color:#243648}
input:focus{outline:none;border-color:#1c5da8}
.hint{color:#8a98a6;font-size:11px}
.show{display:flex;align-items:center;gap:6px;font-size:12px;color:#516173;margin-top:6px;cursor:pointer}
button{font:inherit;border:0;border-radius:5px;padding:11px 18px;background:#e63312;color:#fff;font-weight:bold;cursor:pointer}
button:hover{background:#c92a0f}
.flash{background:#e6f4ea;border:1px solid #a9d6b5;color:#1b6e3a;border-radius:5px;padding:10px 12px;margin:14px 0}
a{color:#1c5da8}
.back{display:inline-block;margin-bottom:14px}
</style>
</head>
<body>
<header><b>КИТ Финанс · Отчёты</b><span class="tag">Настройки · только администратор</span><form method="POST" action="{{ route('logout') }}" style="margin-left:auto">@csrf<button type="submit" style="font:inherit;border:1px solid #cbd6e0;border-radius:5px;padding:6px 12px;background:#fff;color:#526373;cursor:pointer">Выйти</button></form></header>
<main>
<a class="back" href="{{ route('reports.lk-users') }}">← Вернуться к отчёту</a>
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
            <input type="{{ $meta['type'] }}" name="{{ $key }}" value="{{ $values[$key] }}"
                   placeholder="{{ $env[$key] !== '' ? 'из .env: ' . $env[$key] : '' }}"
                   autocomplete="off">
            @if ($env[$key] !== '' && $values[$key] === '')
                <span class="hint">Сейчас действует значение из .env.</span>
            @endif
        </label>
    @endforeach
    </div>

    <label class="show"><input type="checkbox" onclick="document.querySelectorAll('input[type=password]').forEach(i=>i.type=this.checked?'text':'password')"> показать скрытые значения</label>

    <button type="submit">Сохранить</button>
</form>
</main>
</body>
</html>
