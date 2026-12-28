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

    // Смарт-процесс «Представители компаний».
    // Если у клиента ЛК нет контакта в Б24, дополнительно ищем запись этого
    // смарт-процесса по полю lk_field = id ЛК; если нашли — это представитель,
    // такого клиента исключаем из отчёта.
    'smart' => [
        'entity_type_id' => (int) env('BITRIX_SMART_ENTITY_TYPE_ID', 1046),
        // В универсальном API crm.item.* поле называется в camelCase: ufCrm39_...
        'lk_field'       => env('BITRIX_SMART_LK_FIELD', 'ufCrm39_1751958760263'),
    ],

    // Локальное приложение Битрикс24 (SSO-вход).
    // Если значения не заданы, эталон APPLICATION_TOKEN доверяется первому запросу
    // и сохраняется в таблицу bitrix_app_tokens (ключ — member_id).
    'app' => [
        'member_id' => env('BITRIX_APP_MEMBER_ID'), // жёсткая привязка к конкретному порталу
        'token'     => env('BITRIX_APP_TOKEN'),     // фиксированный эталон APPLICATION_TOKEN
    ],
];
