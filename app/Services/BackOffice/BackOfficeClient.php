<?php

namespace App\Services\BackOffice;

use App\Support\Facades\Settings;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Клиент API личного кабинета (BackOffice).
 *
 * Базовый адрес и Basic Auth читаются из Settings (БД → .env), поэтому меняются
 * без деплоя через страницу /settings. Все запросы — GET с JSON-ответом.
 */
class BackOfficeClient
{
    // Предел страниц при обходе списка — защита от зацикливания на битой пагинации.
    private const MAX_PAGES = 2000;

    /**
     * Постранично обходит список: GET {path} с фильтром filter[...].
     *
     * @param string $path   путь API относительно префикса (например, /users)
     * @param string $key    ключ массива записей в ответе (например, users)
     * @param array  $filter фильтр API (уходит в query как filter[...])
     * @param array  $extra  доп. query-параметры (например, claim_owner_type)
     *
     * @return Generator<int,array>
     */
    public function iterate(string $path, string $key, array $filter = [], array $extra = []): Generator
    {
        $perPage = config('backoffice.per_page');

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $data = $this->get($path, $extra + array_filter(['filter' => $filter]) + [
                'page'     => $page,
                'per_page' => $perPage,
            ]);

            $items = $data[$key] ?? [];
            yield from array_values($items);

            // Последняя страница: по total_pages (если API его отдал) или по неполной странице.
            $last = isset($data['total_pages'])
                ? $page >= (int) $data['total_pages']
                : count($items) < $perPage;

            if ($last || !$items) {
                return;
            }
        }

        throw new RuntimeException("Слишком много страниц в {$path}, сократите период.");
    }

    /**
     * Один GET-запрос к API ЛК с Basic Auth и ретраями на сетевые/5xx-ошибки.
     *
     * @throws RuntimeException при ошибке соединения или ответе API с ошибкой
     */
    public function get(string $path, array $query = []): array
    {
        // Адрес ЛК — из настроек, префикс API — из конфига.
        $url = rtrim((string) Settings::get('backoffice.base_url'), '/') . config('backoffice.prefix') . $path;

        try {
            $response = Http::withBasicAuth((string) Settings::get('backoffice.client_id'), (string) Settings::get('backoffice.token'))
                ->acceptJson()
                ->timeout(config('backoffice.timeout'))
                // 3 попытки с паузой 500 мс только на обрыв связи и 502/503/504.
                ->retry(3, 500, fn ($e) => $e instanceof ConnectionException
                    || in_array($e->response?->status(), [502, 503, 504], true), throw: false)
                ->get($url, $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Нет соединения с личным кабинетом: ' . $e->getMessage(), previous: $e);
        }

        $data = $response->json();

        // HTTP-ошибка или бизнес-ошибка в теле ответа (поле error).
        if ($response->failed() || !is_array($data) || !empty($data['error'])) {
            $message = $data['meta']['message'] ?? $data['title'] ?? ('HTTP ' . $response->status());
            throw new RuntimeException("Личный кабинет ({$path}): {$message}");
        }

        return $data;
    }
}
