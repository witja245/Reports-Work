{{-- Страница диагностики соединений с ЛК и Битрикс24. Данные готовит LkUsersReportController@probe. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Проверка соединения — Отчёты</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#200f27;color:#fff;font:14px Arial,sans-serif}
header{background:#2e153a;border-bottom:1px solid #3b2e42;padding:16px 28px;display:flex;align-items:center;gap:12px}
header b{font-size:19px}
.tag{background:#cd2071;border-radius:20px;padding:6px 14px;color:#fff;font-size:13px;font-weight:600}
main{max-width:1100px;margin:auto;padding:24px}
h1{font-size:24px;margin:0 0 6px}
.muted{color:#8d8d9f;font-size:12px}
.card{background:#2e153a;border:1px solid #3b2e42;border-radius:8px;padding:16px 18px;margin:14px 0}
.card .head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px}
.badge{font-weight:bold;border-radius:4px;padding:4px 10px;font-size:12px;color:#fff}
.ok{background:#1b9e4b}
.err{background:#d64545}
.title{font-weight:bold;font-size:15px}
.path{color:#8d8d9f;font-size:12px;font-family:Consolas,monospace}
.row{display:flex;gap:8px;flex-wrap:wrap;font-size:13px}
.k{color:#b9a8c4}
.errmsg{color:#ff9c9c;margin:6px 0}
.keys{color:#c6b6d4;line-height:1.7;word-break:break-all}
a{color:#cd2071}
.nav{margin-left:auto;display:flex;align-items:center;gap:6px}
.nav a{color:#fff;text-decoration:none;font-size:15px;padding:9px 14px;border-radius:6px}
.nav a:hover{background:#3b2e42;color:#fff}
</style>
</head>
<body>
<header><b>КИТ Финанс · Отчёты</b><span class="tag">Диагностика соединений</span><nav class="nav"><a href="{{ route('reports.lk-users') }}">← К отчёту</a></nav><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" style="font:inherit;border:1px solid #3b2e42;border-radius:5px;padding:6px 12px;background:#2e153a;color:#fff;cursor:pointer">Выйти</button></form></header>
<main>
<h1>Проверка соединения</h1>
<p class="muted">Проверено: {{ $checked }} · обновите страницу, чтобы повторить проверку.</p>

{{-- Результат проверки вебхука Битрикс24: доступность и текущий пользователь --}}
<div class="card">
  <div class="head">
    <span class="badge {{ $bitrix['ok'] ? 'ok' : 'err' }}">{{ $bitrix['ok'] ? 'OK' : 'ОШИБКА' }}</span>
    <span class="title">Битрикс24</span>
    <span class="path">{{ \App\Support\Facades\Settings::get('bitrix.portal_url') ?: 'портал не задан' }}</span>
  </div>
  <div class="{{ $bitrix['ok'] ? 'k' : 'errmsg' }}">{{ $bitrix['message'] }}</div>
</div>

{{-- Результаты по эндпоинтам ЛК: статус, число записей, статусы заявок и ключи ответа --}}
@foreach ($lk as $title => $r)
<div class="card">
  <div class="head">
    <span class="badge {{ $r['ok'] ? 'ok' : 'err' }}">{{ $r['ok'] ? 'OK' : 'ОШИБКА' }}</span>
    <span class="title">{{ $title }}</span>
    <span class="path">{{ $r['path'] }}</span>
  </div>
  @if ($r['ok'])
    <div class="row"><span class="k">Записей в ответе: <b>{{ $r['records'] }}</b></span></div>
    @if ($r['statuses'])
      <div class="row" style="margin-top:6px"><span class="k">Статусы:</span><span class="k">{{ implode(', ', $r['statuses']) }}</span></div>
    @endif
    <div class="row" style="margin-top:6px"><span class="k">Ключи:</span><div class="keys">{{ $r['keys'] ? implode(', ', $r['keys']) : '—' }}</div></div>
  @else
    <div class="errmsg">{{ $r['message'] }}</div>
  @endif
</div>
@endforeach

</main>
</body>
</html>
