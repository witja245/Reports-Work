<?php

namespace App\Services\Diagnostics;

use App\Services\BackOffice\BackOfficeClient;
use App\Services\Bitrix\BitrixClient;
use Illuminate\Support\Arr;
use RuntimeException;

/**
 * Проверка доступности источников данных отчёта.
 *
 * Используется и консольной командой report:probe, и страницей диагностики
 * /reports/lk-users/probe. Возвращает структурированный результат по каждому
 * эндпоинту, чтобы его одинаково отображать и в консоли, и в HTML.
 */
class ConnectionsProbe
{
    public function __construct(
        private readonly BackOfficeClient $lk,   // API личного кабинета
        private readonly BitrixClient $bitrix,   // вебхук Битрикс24
    ) {
    }

    /**
     * Проверка доступа к эндпоинтам личного кабинета.
     *
     * @return array<string, array{
     *     ok:bool, path:string, records:int|null,
     *     keys:array<int,string>, statuses:array<int,string>, message:string
     * }>
     */
    public function lk(): array
    {
        // Эндпоинты, которые использует отчёт: [путь, ключ ответа, доп. параметры запроса].
        $requests = [
            'users'            => ['/users', 'users', []],
            'claims: ДБО'      => ['/claims', 'claims', ['claim_owner_type' => 'User', 'filter' => ['kind' => config('report.claim_kinds.dbo')]]],
            'claims: внебиржа' => ['/claims', 'claims', ['claim_owner_type' => 'User', 'filter' => ['kind' => config('report.claim_kinds.otc')]]],
            'contracts'        => ['/contracts', 'contracts', ['contract_owner_type' => 'User']],
            'тесты'            => ['/questionnaires/brief_results', 'brief_results', []],
            'utm'              => ['/utm/referrers', 'utm_referrers', []],
        ];

        $results = [];

        foreach ($requests as $title => [$path, $key, $query]) {
            try {
                // Для проверки достаточно первой страницы (per_page=50).
                $items = $this->lk->get($path, $query + ['per_page' => 50])[$key] ?? [];

                // Собираем уникальные ключи (dot-нотация) по всем записям ответа.
                $keys = [];
                foreach ($items as $item) {
                    $keys += Arr::dot($item);
                }

                // Для заявок дополнительно показываем реальные статусы.
                $statuses = [];
                if ($key === 'claims') {
                    $statuses = array_values(array_filter(array_unique(array_map(
                        fn ($i) => (string) ($i['status'] ?? $i['aasm_state'] ?? ''),
                        $items,
                    ))));
                }

                $results[$title] = [
                    'ok'       => true,
                    'path'     => $path,
                    'records'  => count($items),
                    'keys'     => array_keys($keys),
                    'statuses' => $statuses,
                    'message'  => '',
                ];
            } catch (RuntimeException $e) {
                // Ошибка связи или ответа — фиксируем её текст, не роняя проверку целиком.
                $results[$title] = [
                    'ok'       => false,
                    'path'     => $path,
                    'records'  => null,
                    'keys'     => [],
                    'statuses' => [],
                    'message'  => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Проверка вебхука Битрикс24.
     *
     * @return array{ok:bool, message:string}
     */
    public function bitrix(): array
    {
        try {
            // user.current возвращает текущего пользователя вебхука — признак, что вебхук работает.
            $user = $this->bitrix->call('user.current');
            $name = trim(($user['result']['NAME'] ?? '') . ' ' . ($user['result']['LAST_NAME'] ?? ''));

            return [
                'ok'      => true,
                'message' => 'Вебхук работает' . ($name !== '' ? ', пользователь: ' . $name : '') . '.',
            ];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
