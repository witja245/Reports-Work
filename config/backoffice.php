<?php

/*
 * Настройки клиента API личного кабинета (BackOffice).
 *
 * Базовый адрес, client_id и token реально читаются через Settings
 * (БД → .env), здесь — значения по умолчанию и параметры запросов.
 */
return [
    // Базовый адрес ЛК (переопределяется настройкой backoffice.base_url / BACKOFFICE_BASE_URL).
    'base_url'  => env('BACKOFFICE_BASE_URL', 'https://my.brokerkf.ru'),

    // Общий префикс API для всех эндпоинтов.
    'prefix'    => '/api/v1/back_office',

    // Basic Auth для API ЛК (переопределяются через настройки/БД).
    'client_id' => env('BACKOFFICE_CLIENT_ID'),
    'token'     => env('BACKOFFICE_TOKEN'),

    // Таймаут одного HTTP-запроса к ЛК, сек.
    'timeout'   => (int) env('BACKOFFICE_TIMEOUT', 60),

    // Размер страницы при постраничном обходе списков.
    'per_page'  => (int) env('BACKOFFICE_PER_PAGE', 100),
];
