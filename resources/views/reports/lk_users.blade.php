{{-- Страница отчёта по пользователям ЛК. Стили — public/css/report.css, логика — public/js/report.js. --}}
@include('layouts.header', [
    'title' => 'Отчёт по пользователям ЛК',
    'css' => ['report.css'],
    'tag' => 'Отчёт не сформирован',
    'tagId' => 'generated',
    'showAdminNav' => $config['isAdmin'] ?? false,
])
<h1>Отчёт по пользователям личного кабинета</h1>
<p>Единая выборка клиентов, заявки на открытие ДБО и внебиржевые поручения.</p>

<section class="panel">
    <div class="heading">Параметры формирования отчета</div>
    <div class="params">
        <div class="fields" id="params"></div>
        <button class="primary" id="apply">Сформировать отчёт</button>
        <button id="reset">Сбросить все фильтры</button>
        <span class="muted" id="applied"></span>
    </div>
</section>

<section class="panel">
    <div class="heading" style="display:flex;justify-content:space-between;align-items:center">
        Общие фильтры отчета
        <button id="utmReset" style="font-size:12px">Сбросить фильтры</button>
    </div>
    <div class="fields" id="utmFilters"></div>
</section>

<div id="notice" role="status"></div>
<div class="metrics" id="metrics"></div>

<section class="panel">
    <nav class="tabs" id="tabs"></nav>
    <div class="heading" id="localHeading">Фильтры текущей вкладки</div>
    <p id="scopeNote" style="font-size:13px"></p>
    <div class="fields" id="local"></div>
    <details id="more">
        <summary>Дополнительные фильтры</summary>
        <div class="fields" id="extra" style="margin-top:12px"></div>
    </details>
    <div class="actions">
        <label style="flex:1;max-width:400px">Поиск по всем столбцам<input id="search" placeholder="ФИО, номер заявки, ISIN…"></label>
        <button id="clear" style="align-self:end">Сбросить фильтры вкладки</button>
        <button id="export" class="export" style="align-self:end" disabled>Экспорт в Excel</button>
    </div>
    <div class="tablewrap"><table><thead id="head"></thead><tbody id="body"></tbody></table></div>
    <div class="foot">
        <span id="count" class="muted"></span>
        <span class="muted">Нажмите заголовок столбца для сортировки · ID открывает карточку клиента</span>
    </div>
</section>

<details class="panel">
    <summary>Правила работы</summary>
    <p>Период регистрации включителен. Даты заявок не ограничены концом периода регистрации. UTM-фильтры определяют исходную выборку. Фильтры и поиск главной вкладки передают ID клиентов на вкладки 2 и 3, фильтры этих вкладок действуют только локально.</p>
    <p>Главная: все заявки в работе и все исполненные; при отсутствии исполненных — последняя отклонённая. Если подходящих заявок нет, сохраняется строка клиента. Excel содержит видимые строки сформированных вкладок.</p>
</details>

{{-- Конфигурация для report.js: dataUrl, период по умолчанию, ссылки --}}
<script type="application/json" id="report-config">@json($config)</script>
@include('layouts.footer', ['scripts' => ['report.js']])
