{{-- Страница диагностики соединений с ЛК и Битрикс24. Данные готовит LkUsersReportController@probe. --}}
@include('layouts.header', [
    'title' => 'Проверка соединения — Отчёты',
    'css' => ['probe.css'],
    'tag' => 'Диагностика соединений',
    'backUrl' => route('reports.lk-users'),
])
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

@include('layouts.footer')
