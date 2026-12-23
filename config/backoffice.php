<?php

return [
    'base_url'  => env('BACKOFFICE_BASE_URL', 'https://my.brokerkf.ru'),
    'prefix'    => '/api/v1/back_office',
    'client_id' => env('BACKOFFICE_CLIENT_ID'),
    'token'     => env('BACKOFFICE_TOKEN'),
    'timeout'   => (int) env('BACKOFFICE_TIMEOUT', 60),
    'per_page'  => (int) env('BACKOFFICE_PER_PAGE', 100),
];
