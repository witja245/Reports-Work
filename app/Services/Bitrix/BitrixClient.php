<?php

namespace App\Services\Bitrix;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BitrixClient
{
    public function call(string $method, array $params = []): array
    {
        $webhook = config('bitrix.webhook');
        if (!$webhook) {
            throw new RuntimeException('Не задан BITRIX_WEBHOOK');
        }

        // Сообщения исключений HTTP-клиента содержат URL с токеном вебхука, поэтому не пробрасываем их
        try {
            $response = Http::timeout(config('bitrix.timeout'))
                ->asJson()
                ->post(rtrim($webhook, '/') . "/{$method}.json", $params);
        } catch (\Throwable) {
            throw new RuntimeException("Битрикс24 ({$method}): нет соединения");
        }

        $data = $response->json();

        if ($response->failed() || !is_array($data) || isset($data['error'])) {
            $message = $data['error_description'] ?? $data['error'] ?? ('HTTP ' . $response->status());
            throw new RuntimeException("Битрикс24 ({$method}): {$message}");
        }

        return $data;
    }

    /**
     * Контакты по ID клиентов ЛК, по 50 ID в запросе.
     *
     * @return array<int,array> [id_lk => контакт]
     */
    public function contactsByLkIds(array $lkIds): array
    {
        $fields = config('bitrix.fields');
        $lkField = $fields['lk_id'];
        $select = array_values(array_unique(array_filter(['ID', ...array_values($fields)])));
        $map = [];

        foreach (array_chunk(array_values(array_unique($lkIds)), 50) as $chunk) {
            $start = 0;
            do {
                $data = $this->call('crm.contact.list', [
                    'order'  => ['ID' => 'ASC'],
                    'filter' => ['@' . $lkField => $chunk],
                    'select' => $select,
                    'start'  => $start,
                ]);
                foreach ($data['result'] ?? [] as $contact) {
                    // при дублях берём контакт с меньшим ID
                    $map[(int) $contact[$lkField]] ??= $contact;
                }
                $start = $data['next'] ?? null;
            } while ($start !== null);
        }

        return $map;
    }

    /** @return array<int,string> [id сотрудника => ФИО] */
    public function userNames(array $ids): array
    {
        $names = [];

        foreach (array_chunk(array_values(array_unique(array_filter($ids))), 50) as $chunk) {
            $data = $this->call('user.get', ['FILTER' => ['ID' => $chunk]]);
            foreach ($data['result'] ?? [] as $user) {
                $names[(int) $user['ID']] = trim(($user['LAST_NAME'] ?? '') . ' ' . ($user['NAME'] ?? ''));
            }
        }

        return $names;
    }
}
