{{-- Страница диагностики соединений с ЛК и Битрикс24. Данные готовит LkUsersReportController@probe. --}}
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Проверка соединения — Отчёты</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f9;color:#22313f;font:14px Arial,sans-serif}
header{background:#fff;border-bottom:1px solid #dce3e9;padding:16px 28px;display:flex;align-items:center;gap:12px}
header b{font-size:19px}
.tag{background:#edf1f5;border-radius:4px;padding:5px 8px;color:#526373;font-size:12px}
main{max-width:1100px;margin:auto;padding:24px}
h1{font-size:24px;margin:0 0 6px}
.muted{color:#697a89;font-size:12px}
.card{background:#fff;border:1px solid #dce3e9;border-radius:8px;padding:16px 18px;margin:14px 0}
.card .head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px}
.badge{font-weight:bold;border-radius:4px;padding:4px 10px;font-size:12px;color:#fff}
.ok{background:#1b9e4b}
.err{background:#d64545}
.title{font-weight:bold;font-size:15px}
.path{color:#697a89;font-size:12px;font-family:Consolas,monospace}
.row{display:flex;gap:8px;flex-wrap:wrap;font-size:13px}
.k{color:#516173}
.errmsg{color:#b02a2a;margin:6px 0}
.keys{color:#526373;line-height:1.7;word-break:break-all}
a{color:#1c5da8}
</style>
</head>
<body>
<header><b>КИТ Финанс · Отчёты</b><span class="tag">Диагностика соединений</span><form method="POST" action="{{ route('logout') }}" style="margin-left:auto">@csrf<button type="submit" style="font:inherit;border:1px solid #cbd6e0;border-radius:5px;padding:6px 12px;background:#fff;color:#526373;cursor:pointer">Выйти</button></form></header>
<main>
<h1>Проверка соединения</h1>
<p class="muted">Проверено: {{ $checked }} · обновите страницу, чтобы повторить проверку.</p>

<div class="card">
  <div class="head">
    <span class="badge {{ $bitrix['ok'] ? 'ok' : 'err' }}">{{ $bitrix['ok'] ? 'OK' : 'ОШИБКА' }}</span>
    <span class="title">Битрикс24</span>
    <span class="path">{{ \App\Support\Facades\Settings::get('bitrix.portal_url') ?: 'портал не задан' }}</span>
  </div>
  <div class="{{ $bitrix['ok'] ? 'k' : 'errmsg' }}">{{ $bitrix['message'] }}</div>
</div>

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

<p class="muted"><a href="{{ route('reports.lk-users') }}">← Вернуться к отчёту</a></p>
</main>
</body>
</html>
