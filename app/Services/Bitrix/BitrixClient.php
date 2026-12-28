<?php

namespace App\Services\Bitrix;

use App\Support\Facades\Settings;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Клиент REST API Битрикс24 через входящий вебхук.
 *
 * Вебхук берётся из Settings (БД → .env). Методы возвращают декодированный ответ,
 * при ошибке бросают RuntimeException с текстом ошибки Битрикс24.
 */
class BitrixClient
{
    /**
     * Вызов произвольного REST-метода Битрикс24 через вебхук.
     *
     * @throws RuntimeException если вебхук не задан, нет соединения или Б24 вернул ошибку
     */
    public function call(string $method, array $params = []): array
    {
        $webhook = Settings::get('bitrix.webhook');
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

    /**
     * Текущий сотрудник по токену открытия приложения (AUTH_ID).
     *
     * Используется для SSO: локальное приложение Битрикс24 передаёт AUTH_ID,
     * по нему определяем, какой сотрудник открыл приложение.
     *
     * @param string $authId       AUTH_ID из POST-запроса Битрикс24
     * @param string $restEndpoint база REST (SERVER_ENDPOINT или https://{DOMAIN}/rest/)
     */
    public function currentUser(string $authId, string $restEndpoint): array
    {
        $url = rtrim($restEndpoint, '/') . '/user.current.json';

        try {
            $response = Http::timeout(config('bitrix.timeout'))
                ->acceptJson()
                ->get($url, ['auth' => $authId]);
        } catch (\Throwable $e) {
            // Не выводим токен: вырезаем AUTH_ID из текста ошибки, показываем только хост и причину.
            $reason = str_replace($authId, '***', $e->getMessage());

            throw new RuntimeException("Битрикс24 (user.current): нет соединения с {$restEndpoint} ({$reason})");
        }

        $data = $response->json();

        if ($response->failed() || !is_array($data) || isset($data['error'])) {
            $message = $data['error_description'] ?? $data['error'] ?? ('HTTP ' . $response->status());
            throw new RuntimeException("Битрикс24 (user.current): {$message}");
        }

        return $data['result'] ?? [];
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

    /**
     * Представители компаний: клиенты ЛК, у которых нет контакта в Б24,
     * но есть запись в смарт-процессе (entityTypeId), где поле lk_field равно id клиента ЛК.
     *
     * @return array<int,true> [id_lk => true]
     */
    public function representativeIds(array $lkIds): array
    {
        if (!$lkIds) {
            return [];
        }

        $entityTypeId = (int) config('bitrix.smart.entity_type_id');
        $field = (string) config('bitrix.smart.lk_field');

        // Универсальный API crm.item.* ждёт имя пользовательского поля в camelCase
        // (ufCrm39_...), а не внутренний вид UF_CRM_39_... — приводим на всякий случай.
        if (str_starts_with($field, 'UF_CRM_')) {
            $field = 'ufCrm' . substr($field, 7);
        }

        $found = [];

        // По 50 ID в запросе, с постраничной догрузкой (start/next).
        foreach (array_chunk(array_values(array_unique($lkIds)), 50) as $chunk) {
            $start = 0;
            do {
                $data = $this->call('crm.item.list', [
                    'entityTypeId' => $entityTypeId,
                    'filter'       => ['@' . $field => $chunk],
                    'select'       => ['id', $field],
                    'start'        => $start,
                ]);

                foreach ($data['result']['items'] ?? [] as $item) {
                    $lkId = (int) ($item[$field] ?? 0);
                    if ($lkId) {
                        $found[$lkId] = true;
                    }
                }

                $start = $data['next'] ?? null;
            } while ($start !== null);
        }

        return $found;
    }
}
