<?php

namespace App\Services\BackOffice;

use App\Support\Facades\Settings;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BackOfficeClient
{
    private const MAX_PAGES = 2000;

    /** Все записи списка, страница за страницей. */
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

            $last = isset($data['total_pages'])
                ? $page >= (int) $data['total_pages']
                : count($items) < $perPage;

            if ($last || !$items) {
                return;
            }
        }

        throw new RuntimeException("Слишком много страниц в {$path}, сократите период.");
    }

    public function get(string $path, array $query = []): array
    {
        $url = rtrim((string) Settings::get('backoffice.base_url'), '/') . config('backoffice.prefix') . $path;

        try {
            $response = Http::withBasicAuth((string) Settings::get('backoffice.client_id'), (string) Settings::get('backoffice.token'))
                ->acceptJson()
                ->timeout(config('backoffice.timeout'))
                ->retry(3, 500, fn ($e) => $e instanceof ConnectionException
                    || in_array($e->response?->status(), [502, 503, 504], true), throw: false)
                ->get($url, $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Нет соединения с личным кабинетом: ' . $e->getMessage(), previous: $e);
        }

        $data = $response->json();

        if ($response->failed() || !is_array($data) || !empty($data['error'])) {
            $message = $data['meta']['message'] ?? $data['title'] ?? ('HTTP ' . $response->status());
            throw new RuntimeException("Личный кабинет ({$path}): {$message}");
        }

        return $data;
    }
}
