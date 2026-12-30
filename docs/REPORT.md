# Отчёт по пользователям ЛК — как всё устроено

Небольшая техническая документация: маршруты, авторизация, сборка отчёта, источники данных,
фильтры, диагностика и настройки.

## Обзор

Laravel-приложение (Laravel 13), которое по периоду регистрации собирает пользователей
личного кабинета (ЛК, BackOffice API), объединяет их с данными Битрикс24 и показывает
таблицу с фильтрами, вкладками и выгрузкой в Excel.

Страницы:
- `/reports/lk-users` — сам отчёт;
- `/reports/lk-users/probe` — диагностика соединений (только админ);
- `/settings` — ключи/токены/вебхук (только админ);
- `/login`, `/bitrix-app` — вход.

## Ключевые файлы

```
app/Http/Controllers/LkUsersReportController.php   — страница, JSON-данные, диагностика
app/Http/Controllers/Auth/LoginController.php      — вход по email/паролю
app/Http/Controllers/Auth/BitrixSsoController.php  — SSO-вход из Битрикс24
app/Http/Controllers/SettingsController.php        — страница настроек
app/Services/Report/LkUsersReport.php              — сборка отчёта
app/Services/BackOffice/BackOfficeClient.php       — клиент API ЛК
app/Services/Bitrix/BitrixClient.php               — клиент вебхука Битрикс24
app/Services/Diagnostics/ConnectionsProbe.php      — проверка соединений
app/Services/Settings.php + app/Support/Facades/Settings.php — настройки из БД
resources/views/layouts/header.blade.php           — общий шаблон шапки (head, стили, меню)
resources/views/layouts/footer.blade.php           — общий шаблон подвала (скрипты, закрытие main)
resources/views/reports/lk_users.blade.php         — отчёт (разметка)
resources/views/reports/probe.blade.php            — страница диагностики
resources/views/auth/login.blade.php               — форма входа
resources/views/settings/edit.blade.php            — форма настроек
public/css/{layout,report,probe,settings,login}.css — стили страниц
public/js/{report,toggle-password}.js              — клиентские скрипты
config/report.php, config/bitrix.php, config/backoffice.php
```

## Маршруты

| Маршрут | Обработчик | Доступ |
|---|---|---|
| `GET /` | редирект: авторизован → отчёт, иначе → вход | все |
| `GET/POST /login` | `LoginController@showLoginForm` / `@login` | гость |
| `POST /logout` | `LoginController@logout` | авторизован |
| `GET/POST /bitrix-app` | `BitrixSsoController@entry` (CSRF исключён) | Битрикс24 |
| `GET /reports/lk-users` | `LkUsersReportController@index` | `auth` |
| `GET /reports/lk-users/data` | `LkUsersReportController@data` (JSON) | `auth` |
| `GET /reports/lk-users/probe` | `LkUsersReportController@probe` | `auth` + `admin` |
| `GET/POST /settings` | `SettingsController@edit` / `@update` | `auth` + `admin` |

## Авторизация и роли

- **Обычный вход** — сессионная авторизация Laravel, таблица `users` (email + хеш пароля).
  Пользователь создаётся командой:
  `php artisan report:make-user user@example.com [--password=...] [--admin]`.
  Повторный запуск с тем же email обновляет пароль/имя; `--admin` выставляет `users.is_admin = true`.
- **SSO из Битрикс24** — `/bitrix-app`. Битрикс24 открывает приложение POST-запросом
  с `AUTH_ID`, `member_id`, `APPLICATION_TOKEN`. Приложение:
  1. сверяет `APPLICATION_TOKEN` с эталоном (`settings`/`.env` или `bitrix_app_tokens`,
     при первом запуске — trust-on-first-use по `member_id`);
  2. по `AUTH_ID` вызывает `user.current` на `https://{DOMAIN}/rest/` и получает сотрудника;
  3. мапит его на пользователя `users` по `bitrix_id` или `email` (создаёт при отсутствии) и логинит.
  Если открыть `/bitrix-app` напрямую без `AUTH_ID` — редирект на обычную форму входа.
- **Админ** — `middleware('admin')` → `EnsureUserIsAdmin` (`users.is_admin`).
- Middleware `ReportBasicAuth` остался в проекте как legacy-вариант (HTTP Basic по
  `REPORT_USER`/`REPORT_PASSWORD`) и в маршрутах больше не используется.

## Страница отчёта (фронтенд)

Разметка — `resources/views/reports/lk_users.blade.php`, стили — `public/css/layout.css` + `public/css/report.css`,
логика — `public/js/report.js` (конфиг передаётся JSON-блоком `#report-config`). Сборка фронтенда (npm/vite) не нужна.

**Параметры формирования отчета** (верхний блок, одна строка):
- даты «Регистрация с / по»;
- селект «Сколько вкладок показывать» (`all` — все три, `cl` — только клиенты);
- кнопки «Сформировать отчёт», «Сбросить все фильтры».

**Общие фильтры отчета** (блок ниже): UTM-метки `utm_source`, `utm_partner`, `utm_medium`,
`utm_campaign`, `utm_original_url`, `utm_content` + кнопка «Сбросить фильтры».

**Вкладки**: «Клиенты (главная)», «Заявки откр. ДБО», «Внебиржевые сделки».
У каждой — свои локальные фильтры, поиск по всем столбцам и сортировка по клику на заголовок.
ID клиента ЛК и ID клиента Б24 открывают карточки (ЛК/Битрикс24), а «ID заявки ЛК» —
ссылку на заявку в ЛК (`CFG.lkUrl`, `CFG.b24Url`, `CFG.claimUrl`).
«Экспорт в Excel» формирует XLSX прямо в браузере (без сервера).

### Как работает загрузка и фильтры

1. При открытии страницы данные не грузятся — показывается «Отчёт не сформирован».
2. Клик «Сформировать отчёт» → `GET /reports/lk-users/data?from=...&to=...&fresh=...`.
   Флаг `fresh` = 1, если период тот же и фильтры изменились (перечитать в обход кеша).
3. Ответ: `{ generatedAt, clients, dbo, otc, warnings }`.
4. **UTM-фильтры** (`utmSpec`) применяются клиентски в `cohort()`: отбор клиентов по периоду
   (`reg`) и меткам (`match` — подстрока без учёта регистра или `__empty`). Значения для
   выпадающих списков `source/partner/medium/campaign` строятся из загруженных `clients`
   (`refreshUtm()`), поэтому доступны после первого формирования. Смена метки применяется
   сразу (делегированный `onUtmChange`), без повторного нажатия кнопки.
5. **Локальные фильтры вкладки** и поиск работают по `localState[tab]` и `passes()`; главная
   вкладка передаёт отобранные ID клиентов на вкладки 2 и 3.
6. Главная вкладка показывает: заявки «в работе» + все «Исполнена», а при их отсутствии —
   последнюю «Отклонена»; если заявок нет — строку клиента.

## Сборка отчёта (бэкенд)

`LkUsersReport::build($from, $to, $fresh)`:

1. `users($start, $end)` — `GET /users` за период (`created_at`), с повторной проверкой периода.
2. `contacts($ids)` — контакты Б24 по `UF_USER_ID_LK` (`contactsByLkIds`).
3. `excludeRepresentatives($users, $contacts)` — исключение представителей компаний (см. ниже).
4. `utm($start)` — `GET /utm/referrers` (метки); `details($ids)` — `GET /users/{id}` (там есть
   `utm_partner`, `utm_content`); источники склеиваются: `details + utm`.
5. `passedTests()` — `GET /questionnaires/brief_results` (kind `share_zpif`).
6. `contracts($start, $users)` — `GET /contracts` (kind `broking`).
7. `staffNames($contacts)` — ФИО сотрудников по `user.get`.
8. `claims('dbo'|'otc', ...)` — `GET /claims` (kind `bo_origin` / `bo_otc_transaction_deal`).
9. Формируется `clients[]` (поля клиента), `dbo[]`, `otc[]`, `warnings[]`.

Доступ к API:
- ЛК — `BackOfficeClient::get()/iterate()`: base URL и Basic Auth из `Settings`
  (`backoffice.base_url`, `client_id`, `token`), ретраи 3×500 мс на сетевые/502/503/504,
  постраничный обход (`page`/`per_page`), разбор ошибок API.
- Битрикс24 — `BitrixClient::call()`: вебхук из `Settings` (`bitrix.webhook`),
  POST на `{webhook}/{method}.json`.

Ошибки по отдельным источникам не роняют отчёт: пишутся в `warnings` и показываются на
странице; при наличии предупреждений отчёт не кешируется. Кеш — `Cache` по ключу
`report:lk-users:{from}:{to}` на `report.cache_ttl` секунд (по умолчанию 300).

## Источники данных

| Данные | Источник |
|---|---|
| Клиент, паспорт, анкета, телефон, почта | `GET /users` |
| UTM (`source/medium/campaign/partner/content/url`) | `GET /utm/referrers`, `GET /users/{id}` |
| Заявки ДБО | `GET /claims`, kind=`bo_origin` |
| Внебиржевые сделки | `GET /claims`, kind=`bo_otc_transaction_deal` |
| Номер и дата ДБО | `GET /contracts` (broking) |
| «Тест Паи» | `GET /questionnaires/brief_results` |
| ID Б24, закрепления, согласие | Б24: `crm.contact.list` по `UF_USER_ID_LK`, `user.get` |

## Исключение представителей компаний

1. Уже при поиске контакта в Б24 клиенты без контакта попадают в `$missing`.
2. Для `$missing` выполняется `BitrixClient::representativeIds()` — `crm.item.list` по
   смарт-процессу `entityTypeId = 1046` с фильтром
   `@ufCrm39_1751958760263 = [...id ЛК...]` (по 50 ID, с пагинацией `start/next`).
3. Если id ЛК найден в смарт-процессе — клиент исключается из `$users` ещё до сборки
   заявок/UTM/остального, поэтому не попадает ни в одну вкладку и не считается в метриках.
4. При ошибке запроса (например, у вебхука нет права `crm`) — предупреждение в `warnings`,
   клиенты не исключаются.

Настройки: `config/bitrix.php` → `smart.entity_type_id` (env `BITRIX_SMART_ENTITY_TYPE_ID`,
по умолчанию `1046`) и `smart.lk_field` (env `BITRIX_SMART_LK_FIELD`,
по умолчанию `ufCrm39_1751958760263`). Вебхуку Битрикс24 нужны права `crm` и `user`.

## Настройки в БД

`App\Services\Settings` (фасад `Settings`) хранит пары `key → value` в таблице `settings`,
кеширует их в `settings.all`. Приоритет: **БД → `config()/.env`**.

Страница `/settings` (только админ) редактирует:
- ЛК: `backoffice.base_url`, `backoffice.client_id`, `backoffice.token`;
- Б24: `bitrix.webhook`, `bitrix.portal_url`;
- SSO: `bitrix.app.member_id`, `bitrix.app.token`.

Пустое поле при сохранении удаляет значение из БД — действует значение из `.env`.

## Диагностика соединений

`ConnectionsProbe` проверяет:
- ЛК: `users`, `claims: ДБО`, `claims: внебиржа`, `contracts`, `тесты`, `utm` —
  статус, число записей, ключи ответа, статусы заявок;
- Б24: вызов `user.current`.

Используется:
- командой `php artisan report:probe` (вывод в консоль);
- страницей `/reports/lk-users/probe` (только админ).

## Команды

| Команда | Назначение |
|---|---|
| `php artisan report:make-user {email} [--name=] [--password=] [--admin]` | создать/обновить пользователя |
| `php artisan report:probe` | проверить доступ к API ЛК и показать ключи ответов |

## Конфиги и окружение

- `config/report.php` — `cache_ttl`, `timezone`, `claim_kinds`, `statuses`, `in_work`,
  `test_kinds`, `user_details`, `concurrency`, пути полей заявок `claim.*`.
- `config/bitrix.php` — `webhook`, `portal_url`, `timeout`, `fields.*` (поля контакта),
  `smart.*` (смарт-процесс представителей), `app.*` (SSO).
- `config/backoffice.php` — `base_url`, `prefix` (`/api/v1/back_office`), `client_id`,
  `token`, `timeout`, `per_page`.
- Основные env: `BACKOFFICE_*`, `BITRIX_WEBHOOK`, `BITRIX_PORTAL_URL`,
  `BITRIX_FIELD_PERMANENT/TEMPORARY/CONSENT`, `BITRIX_SMART_*`, `BITRIX_APP_*`,
  `REPORT_CACHE_TTL`, `REPORT_USER_DETAILS`, `REPORT_CONCURRENCY`.

## База данных

- `users` — пользователи входа (+ `bitrix_id`, `is_admin`).
- `settings` — настройки интеграций (`key` — первичный ключ).
- `bitrix_app_tokens` — эталон `APPLICATION_TOKEN` по `member_id` для SSO.
- `cache`, `jobs` — стандартные таблицы Laravel (кеш отчёта и настроек).

## Запуск (кратко)

```
composer install
php artisan migrate
php artisan report:make-user admin@example.com --admin
php artisan config:clear
php artisan serve
```

Открыть `/reports/lk-users`, войти; настройки интеграций — `/settings`,
проверка доступов — `php artisan report:probe`.
