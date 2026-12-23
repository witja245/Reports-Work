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
.tag{background:#3b2e42;border-radius:4px;padding:5px 8px;color:#cd2071;font-size:12px}
main{max-width:720px;margin:auto;padding:24px}
h1{font-size:24px;margin:0 0 6px}
p{margin:6px 0;color:#b9a8c4}
.card{background:#2e153a;border:1px solid #3b2e42;border-radius:8px;padding:18px;margin:16px 0}
.card h2{font-size:15px;margin:0 0 14px}
label{display:flex;flex-direction:column;gap:6px;font-size:12px;color:#c6b6d4;margin:12px 0}
input{font:inherit;border:1px solid #3b2e42;border-radius:5px;padding:9px 10px;background:#200f27;color:#fff}
input:focus{outline:none;border-color:#cd2071}
.hint{color:#8d8d9f;font-size:11px}
.show{display:flex;align-items:center;gap:6px;font-size:12px;color:#c6b6d4;margin-top:6px;cursor:pointer}
button{font:inherit;border:0;border-radius:5px;padding:11px 18px;background:#cd2071;color:#fff;font-weight:bold;cursor:pointer}
button:hover{background:#94005f}
.flash{background:#1f3324;border:1px solid #2f7a43;color:#7fd69a;border-radius:5px;padding:10px 12px;margin:14px 0}
a{color:#cd2071}
.back{display:inline-block;margin-bottom:14px}
</style>
</head>
<body>
<header><b>КИТ Финанс · Отчёты</b><span class="tag">Настройки · только администратор</span><form method="POST" action="{{ route('logout') }}" style="margin-left:auto">@csrf<button type="submit" style="font:inherit;border:1px solid #3b2e42;border-radius:5px;padding:6px 12px;background:#2e153a;color:#fff;cursor:pointer">Выйти</button></form></header>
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
