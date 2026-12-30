<?php

namespace App\Services\Report;

use App\Services\BackOffice\BackOfficeClient;
use App\Services\Bitrix\BitrixClient;
use App\Support\Facades\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Сборка отчёта по пользователям ЛК.
 *
 * Собирает пользователей за период из ЛК, обогащает данными Битрикс24
 * (контакты, закрепления, исключение представителей компаний), UTM-метками,
 * заявками ДБО/внебиржи и договорами. Результат кешируется в Cache.
 */
class LkUsersReport
{
    /** Предупреждения по неполным данным (попадают в ответ и отключают кеш). */
    private array $warnings = [];

    public function __construct(
        private readonly BackOfficeClient $lk,
        private readonly BitrixClient $bitrix,
    ) {
    }

    /** Все пользователи, зарегистрированные за период (даты включительно), с заявками и данными Б24. */
    public function build(string $from, string $to, bool $fresh = false): array
    {
        $key = "report:lk-users:{$from}:{$to}";

        if (!$fresh && ($cached = Cache::get($key))) {
            return $cached;
        }

        $this->warnings = [];
        $tz = config('report.timezone');
        $start = CarbonImmutable::parse($from, $tz)->startOfDay();
        $end = CarbonImmutable::parse($to, $tz)->endOfDay();

        $users = $this->users($start, $end);
        $ids = array_keys($users);

        // Контакты Б24 по ID клиентов ЛК — нужны и для закреплений, и для отсева представителей.
        $contacts = $ids ? $this->contacts($ids) : [];

        // Исключаем представителей компаний: контакт не найден, но есть запись в смарт-процессе.
        $users = $this->excludeRepresentatives($users, $contacts);
        $ids = array_keys($users);

        $utm = $ids ? $this->utm($start) : [];
        $details = $ids ? $this->details($ids) : [];
        $passed = $ids ? $this->passedTests() : [];
        $contracts = $ids ? $this->contracts($start, $users) : [];
        $names = $ids ? $this->staffNames($contacts) : [];

        $clients = [];
        foreach ($users as $id => $user) {
            $referrer = ($details[$id]['utm_referrers'][0] ?? []) + ($utm[$id] ?? []);
            $client = $this->client($user, $contacts[$id] ?? [], $names, $referrer);
            $client['test'] = $passed === null ? '' : (isset($passed[$id]) ? 'Да' : 'Нет');
            $clients[] = $client;
        }

        $report = [
            'generatedAt' => CarbonImmutable::now($tz)->format('d.m.Y H:i'),
            'clients'     => $clients,
            'dbo'         => $ids ? $this->claims('dbo', $start, $users, $contracts) : [],
            'otc'         => $ids ? $this->claims('otc', $start, $users, $contracts) : [],
            'warnings'    => $this->warnings,
        ];

        // неполный отчёт не кешируем
        if (!$this->warnings) {
            Cache::put($key, $report, config('report.cache_ttl'));
        }

        return $report;
    }

    /**
     * Все пользователи ЛК, зарегистрированные за период (даты включительно).
     *
     * @return array<int,array> [id пользователя => данные из /users]
     */
    private function users(CarbonImmutable $start, CarbonImmutable $end): array
    {
        // Фильтр API по дате создания (на секунду шире периода, точная проверка — ниже).
        $filter = ['created_at' => [
            'gt' => $start->subSecond()->toIso8601String(),
            'lt' => $end->addSecond()->toIso8601String(),
        ]];

        $users = [];
        foreach ($this->lk->iterate('/users', 'users', $filter) as $user) {
            // повторная проверка периода на нашей стороне
            if (!empty($user['created_at'])) {
                $created = CarbonImmutable::parse($user['created_at']);
                if ($created->lt($start) || $created->gt($end)) {
                    continue;
                }
            }
            $users[(int) $user['id']] = $user;
        }

        return $users;
    }

    /** Заявки всех клиентов одним постраничным запросом, а не по запросу на клиента. */
    private function claims(string $type, CarbonImmutable $start, array $users, array $contracts): array
    {
        $rows = [];
        $items = $this->lk->iterate('/claims', 'claims', [
            'kind'       => config("report.claim_kinds.{$type}"),
            'created_at' => ['gt' => $start->subSecond()->toIso8601String()],
        ], ['claim_owner_type' => 'User']);

        foreach ($items as $claim) {
            // Владелец заявки: user_id или owner_id при owner_type = User.
            $userId = (int) ($claim['user_id'] ?? (($claim['owner_type'] ?? '') === 'User' ? $claim['owner_id'] : 0));
            // Заявки чужих/исключённых клиентов игнорируем.
            if (!isset($users[$userId])) {
                continue;
            }

            $status = (string) $this->pick($claim, 'status');
            $number = (string) $this->pick($claim, 'contract');
            $contract = $this->findContract($claim, $number, $status, $type, $contracts[$userId] ?? []);
            $row = [
                'id'           => $userId,
                'num'          => (string) $this->pick($claim, 'num'),
                'date'         => $this->date($this->pick($claim, 'date')),
                'status'       => config("report.statuses.{$status}", $status),
                'inWork'       => in_array($status, config('report.in_work'), true),
                'contract'     => (string) ($contract['inner_code'] ?? $number),
                'contractDate' => $this->date($contract['signed_at'] ?? null),
            ];

            // ID заявки в ЛК — по нему строится ссылка на заявку (вкладки ДБО и внебиржа).
            $row['claim'] = $this->pick($claim, 'id');

            if ($type === 'dbo') {
                $row['dept'] = (string) $this->pick($claim, 'dept');
            } else {
                foreach (['paper', 'isin', 'qty', 'price', 'price_deal', 'commission', 'currency'] as $field) {
                    $row[$field] = $this->pick($claim, $field);
                }
                $row['currency'] = mb_strtoupper((string) $row['currency']);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /** Договоры брокерского обслуживания: [id клиента => список]. */
    private function contracts(CarbonImmutable $start, array $users): array
    {
        $map = [];

        try {
            $filter = ['created_at' => ['gt' => $start->subSecond()->toIso8601String()]];
            foreach ($this->lk->iterate('/contracts', 'contracts', $filter, ['contract_owner_type' => 'User']) as $contract) {
                $owner = (int) ($contract['contract_owner_id'] ?? 0);
                if (isset($users[$owner]) && ($contract['kind'] ?? '') === 'broking') {
                    $map[$owner][] = $contract;
                }
            }
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'Договоры не получены: ' . $e->getMessage();
        }

        return $map;
    }

    /**
     * Договор заявки: по владельцу заявки или по номеру. Для исполненной заявки ДБО без номера
     * берётся договор клиента, только если он единственный.
     */
    private function findContract(array $claim, string $number, string $status, string $type, array $contracts): array
    {
        foreach ($contracts as $contract) {
            if (($claim['owner_type'] ?? '') === 'Contract' && (int) ($contract['id'] ?? 0) === (int) ($claim['owner_id'] ?? 0)) {
                return $contract;
            }
            if ($number !== '' && (string) ($contract['inner_code'] ?? '') === $number) {
                return $contract;
            }
        }

        return $type === 'dbo' && $number === '' && $status === 'done' && count($contracts) === 1 ? $contracts[0] : [];
    }

    /** @return array<int,true>|null null — результаты получить не удалось */
    private function passedTests(): ?array
    {
        $passed = [];

        try {
            foreach (config('report.test_kinds') as $kind) {
                foreach ($this->lk->iterate('/questionnaires/brief_results', 'brief_results', ['kind' => $kind]) as $row) {
                    if (!empty($row['state'])) {
                        $passed[(int) $row['user_id']] = true;
                    }
                }
            }
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'Результаты тестов не получены: ' . $e->getMessage();

            return null;
        }

        return $passed;
    }

    /** Карточки пользователей параллельными запросами. */
    private function details(array $ids): array
    {
        if (!config('report.user_details')) {
            return [];
        }

        $result = [];
        $failed = 0;
        $base = rtrim((string) Settings::get('backoffice.base_url'), '/') . config('backoffice.prefix');

        foreach (array_chunk($ids, max(1, config('report.concurrency'))) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($id) => $pool->as((string) $id)
                    ->withBasicAuth((string) Settings::get('backoffice.client_id'), (string) Settings::get('backoffice.token'))
                    ->acceptJson()
                    ->timeout(config('backoffice.timeout'))
                    ->get("{$base}/users/{$id}"),
                $chunk,
            ));

            foreach ($chunk as $id) {
                $response = $responses[(string) $id] ?? null;
                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $data = (array) $response->json();
                    $result[$id] = $data['user'] ?? $data;
                } else {
                    $failed++;
                }
            }
        }

        if ($failed) {
            $this->warnings[] = "Не получены карточки пользователей ({$failed}): utm_partner и utm_content у них могут быть пустыми.";
        }

        return $result;
    }

    /** @return array<int,array> [id клиента => первая по времени метка] */
    private function utm(CarbonImmutable $start): array
    {
        $map = [];

        try {
            // метка могла быть записана незадолго до регистрации
            $filter = ['created_at' => ['gt' => $start->subDays(90)->toIso8601String()]];
            foreach ($this->lk->iterate('/utm/referrers', 'utm_referrers', $filter) as $row) {
                $id = (int) ($row['user_id'] ?? 0);
                if (!isset($map[$id]) || ($row['created_at'] ?? '') < ($map[$id]['created_at'] ?? '')) {
                    $map[$id] = $row;
                }
            }
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'UTM-метки не получены: ' . $e->getMessage();
        }

        return $map;
    }

    /**
     * Контакты Б24 по ID клиентов ЛК (обёртка с обработкой ошибки).
     *
     * @return array<int,array> [id_lk => контакт]
     */
    private function contacts(array $ids): array
    {
        try {
            return $this->bitrix->contactsByLkIds($ids);
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'Данные Битрикс24 (контакты) получены не полностью: ' . $e->getMessage();

            return [];
        }
    }

    /**
     * Исключение представителей компаний.
     *
     * Если у клиента нет контакта в Б24, дополнительно проверяем смарт-процесс:
     * найдена запись с полем lk_field = id ЛК — значит это представитель, исключаем.
     */
    private function excludeRepresentatives(array $users, array $contacts): array
    {
        // Клиенты без контакта в Б24 — кандидаты на проверку.
        $missing = array_values(array_diff(array_keys($users), array_keys($contacts)));
        if (!$missing) {
            return $users;
        }

        try {
            $representatives = $this->bitrix->representativeIds($missing);
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'Проверка представителей компаний не выполнена: ' . $e->getMessage();

            return $users;
        }

        foreach ($representatives as $id => $_) {
            unset($users[$id]);
        }

        return $users;
    }

    /** ФИО сотрудников по полям закрепления в контактах. */
    private function staffNames(array $contacts): array
    {
        $staff = [];
        foreach ($contacts as $contact) {
            foreach (['permanent', 'temporary'] as $key) {
                $staff[] = (int) $this->contactValue($contact, $key);
            }
        }

        if (!$staff) {
            return [];
        }

        try {
            return $this->bitrix->userNames($staff);
        } catch (\RuntimeException $e) {
            report($e);
            $this->warnings[] = 'ФИО сотрудников не получены: ' . $e->getMessage();

            return [];
        }
    }

    /** Строка клиента для отчёта: данные ЛК + контакт Б24 + UTM-метки. */
    private function client(array $u, array $contact, array $names, array $referrer): array
    {
        $person = $u['person_info'] ?? [];
        $email = ($u['contact_email'] ?? '') ?: ($person['contact_email'] ?? '') ?: ($person['unconfirmed_email'] ?? '');
        $email = preg_match('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', (string) $email, $m) ? $m[0] : '';

        $staff = function (string $key) use ($contact, $names): string {
            $id = (int) $this->contactValue($contact, $key);

            return $id ? ($names[$id] ?? "ID {$id}") : '';
        };

        // пусто, если поле не настроено или контакт не найден
        $flag = function (string $key) use ($contact): string {
            if (!$contact || !config("bitrix.fields.{$key}")) {
                return '';
            }

            return in_array($this->contactValue($contact, $key), [true, 1, '1', 'Y', 'Да'], true) ? 'Да' : 'Нет';
        };

        return [
            'id'        => (int) $u['id'],
            'b24'       => isset($contact['ID']) ? (int) $contact['ID'] : '',
            'reg'       => $this->date($u['created_at'] ?? null),
            'name'      => trim(implode(' ', array_filter([$u['surname'] ?? '', $u['name'] ?? '', $u['patronymic'] ?? '']))),
            'birth'     => $this->date($u['birthday'] ?? null),
            'email'     => $email,
            'phone'     => $this->phone($u),
            'form'      => !empty($person['is_anket_data_confirmed'] ?? $u['is_filled'] ?? null) ? 'Да' : 'Нет',
            'passport'  => !empty($u['pass_series']) && !empty($u['pass_number']) ? 'Да' : 'Нет',
            'test'      => '',
            'consent'   => $flag('consent'),
            'permanent' => $staff('permanent'),
            'temporary' => $staff('temporary'),
            'partner'   => (string) ($referrer['utm_partner'] ?? ''),
            'source'    => (string) ($referrer['utm_source'] ?? ''),
            'medium'    => (string) ($referrer['utm_medium'] ?? ''),
            'campaign'  => (string) ($referrer['utm_campaign'] ?? ''),
            'content'   => (string) ($referrer['utm_content'] ?? ''),
            'url'       => (string) ($referrer['original_url'] ?? ''),
        ];
    }

    /** Значение поля контакта Б24 по логическому ключу (permanent/temporary/consent). */
    private function contactValue(array $contact, string $key): mixed
    {
        $field = config("bitrix.fields.{$key}");

        return $field ? ($contact[$field] ?? null) : null;
    }

    /** Берёт первое непустое значение из заявки по путям из config('report.claim.*'). */
    private function pick(array $claim, string $key): mixed
    {
        foreach (config("report.claim.{$key}", []) as $path) {
            $value = data_get($claim, $path);
            if ($value !== null && $value !== '' && !is_array($value)) {
                return $value;
            }
        }

        return '';
    }

    /** Дата в формате Y-m-d (пустая строка, если значения нет). */
    private function date(mixed $value): string
    {
        if (!$value) {
            return '';
        }

        try {
            $date = CarbonImmutable::parse((string) $value, config('report.timezone'));

            return $date->setTimezone(config('report.timezone'))->format('Y-m-d');
        } catch (\Exception) {
            return (string) $value;
        }
    }

    /** Телефон клиента в формате «+7 (999) 123-45-67». */
    private function phone(array $u): string
    {
        [$code, $number] = array_pad(explode(':', (string) ($u['main_phone_full_str'] ?? ''), 2), 2, null);
        if ($number === null) {
            [$code, $number] = ['7', (string) ($u['main_phone'] ?? '')];
        }
        $code = preg_replace('/\D+/', '', $code) ?: '7';
        $number = preg_replace('/\D+/', '', $number);

        if (strlen($number) === 10) {
            return sprintf('+%s (%s) %s-%s-%s', $code, substr($number, 0, 3), substr($number, 3, 3), substr($number, 6, 2), substr($number, 8));
        }

        return $number !== '' ? "+{$code}{$number}" : '';
    }
}
