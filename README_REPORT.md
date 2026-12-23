# Отчёт по пользователям ЛК (Laravel 12)

## Установка

1. Распакуйте архив в корень проекта (существующие файлы не перезаписываются).
2. В конец `routes/web.php` добавьте строку:

       require __DIR__.'/report.php';

3. Добавьте в `.env`:

       BACKOFFICE_BASE_URL=https://my.brokerkf.ru
       BACKOFFICE_CLIENT_ID=
       BACKOFFICE_TOKEN=

       # входящий вебхук Битрикс24 с правами crm и user
       BITRIX_WEBHOOK=https://ваш-портал/rest/1/ключ/
       BITRIX_PORTAL_URL=https://ваш-портал

       # логин и пароль на страницу отчёта
       REPORT_USER=
       REPORT_PASSWORD=

       # поля контакта (если заполнены в Битрикс)
       BITRIX_FIELD_PERMANENT=ASSIGNED_BY_ID
       BITRIX_FIELD_TEMPORARY=
       BITRIX_FIELD_CONSENT=

4. `php artisan config:clear`
5. `php artisan report:probe` — проверяет доступ к API ЛК и показывает ключи ответов.
6. Откройте `/reports/lk-users`.

Тесты: `php artisan test --filter=LkUsersReportTest`.

## Откуда берутся данные

| Колонки | Источник |
|---|---|
| Клиент, паспорт, анкета, телефон, почта | GET /users |
| utm_* | GET /utm/referrers, GET /users/{id} |
| Заявки ДБО | GET /claims, kind=bo_origin |
| Внебиржевые сделки | GET /claims, kind=bo_otc_transaction_deal |
| Номер и дата ДБО | GET /contracts (broking) |
| Тест Паи | GET /questionnaires/brief_results (share_zpif, am_share_zpif) |
| ID Б24, закрепления, согласие | Битрикс24: crm.contact.list по UF_USER_ID_LK, user.get |

## Проверьте эти допущения

- «Тест Паи» = пройден тест share_zpif или am_share_zpif.
- «В работе» на главной = in_queue, in_process, elaboration, wait_for_sign.
- Постоянное закрепление = ответственный за контакт.
- Дата ДБО = signed_at договора. Если в заявке нет номера договора, берётся единственный
  брокерский договор клиента (только для исполненной заявки).
- Дата внебиржевой сделки = дата создания заявки.
- «Подразделение» пустое: в API заявок такого поля нет.

Настройки: `config/report.php`, `config/bitrix.php`.

## Нагрузка

utm_partner и utm_content требуют запроса карточки на каждого клиента. На больших периодах это
самая долгая часть; отключается через `REPORT_USER_DETAILS=false`. Если веб-сервер обрывает
долгие запросы, увеличьте таймаут (fastcgi_read_timeout) или сократите период.
Результат кешируется на 5 минут; повторное нажатие «Сформировать отчёт» читает данные заново.
