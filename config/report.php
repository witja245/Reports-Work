<?php

/*
 * Соответствие полей API личного кабинета колонкам отчёта.
 * Пути задаются в dot-нотации, берётся первое непустое значение.
 * Проверить реальные ключи: php artisan report:probe
 */
return [
    'cache_ttl' => (int) env('REPORT_CACHE_TTL', 300),
    'timezone'  => 'Europe/Moscow',

    // Доступ к странице отчёта (HTTP Basic)
    'user'     => env('REPORT_USER'),
    'password' => env('REPORT_PASSWORD'),

    'claim_kinds' => [
        'dbo' => 'bo_origin',               // Заключение договора БО
        'otc' => 'bo_otc_transaction_deal', // Поручение на внебиржевую сделку
    ],

    // Статусы из документации API
    'statuses' => [
        'draft'         => 'Черновик',
        'order_draft'   => 'Черновик Винвестор',
        'in_queue'      => 'Новая',
        'in_process'    => 'В работе',
        'elaboration'   => 'Необходимы уточнения',
        'wait_for_sign' => 'Требуется подпись',
        'done'          => 'Исполнена',
        'rejected'      => 'Отклонена',
        'wrong'         => 'Ошибочная',
        'cancel'        => 'Отменена',
    ],

    // Какие статусы на главной вкладке считаются «в работе»
    'in_work' => ['in_queue', 'in_process', 'elaboration', 'wait_for_sign'],

    // «Тест Паи»: какие тесты из /questionnaires/brief_results учитывать
    'test_kinds' => ['share_zpif'],

    // utm_partner и utm_content есть только в GET /users/{id}
    'user_details' => (bool) env('REPORT_USER_DETAILS', true),
    'concurrency'  => (int) env('REPORT_CONCURRENCY', 10),

    'claim' => [
        'id'           => ['id'],
        'num'          => ['inner_code', 'id'],
        'date'         => ['created_at'],
        'status'       => ['status'],
        'dept'         => [], // в API заявок такого поля нет
        // номер договора в самой заявке ДБО; иначе берётся из GET /contracts
        'contract'     => ['data.contract_inner_code'],
        'paper'        => ['data.paper.name', 'data.paper.full_name_pif', 'data.papers.0.full_name_pif'],
        'isin'         => ['data.paper.isin_code', 'data.papers.0.isin_code'],
        'qty'          => ['data.count_and_price.count_piece', 'data.count_and_price.count_condition', 'data.papers.0.count_nrd_papers'],
        'price'        => ['data.count_and_price.price', 'data.count_and_price.price_percent', 'data.papers.0.deal_price'],
        'price_deal'   => ['data.count_and_price.price_deal'],
        'commission'   => ['data.count_and_price.commission'],
        'currency'     => ['data.count_and_price.currency', 'data.papers.0.currency_of_price'],
    ],
];
