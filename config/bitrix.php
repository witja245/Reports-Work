<?php

return [
    // Входящий вебхук с правами crm и user: https://portal.example.ru/rest/1/xxxxxxxx/
    'webhook'    => env('BITRIX_WEBHOOK'),
    // Адрес портала для ссылок на контакты
    'portal_url' => env('BITRIX_PORTAL_URL'),
    'timeout'    => (int) env('BITRIX_TIMEOUT', 60),

    // Поля контакта
    'fields' => [
        'lk_id'     => 'UF_USER_ID_LK',
        'permanent' => env('BITRIX_FIELD_PERMANENT', 'ASSIGNED_BY_ID'), // ID сотрудника
        'temporary' => env('BITRIX_FIELD_TEMPORARY'),                   // UF_* с ID сотрудника
        'consent'   => env('BITRIX_FIELD_CONSENT'),                     // UF_* да/нет
    ],
];
