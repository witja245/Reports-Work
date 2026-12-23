<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Тесты отчёта по пользователям ЛК.
 *
 * API ЛК и Битрикс24 подменяются через Http::fake, поэтому тесты не ходят в сеть.
 * Доступ проверяется как для авторизованного пользователя, так и для гостя.
 */
class LkUsersReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Минимальная конфигурация под тесты (реальные адреса заменены).
        config([
            'cache.default' => 'array',
            'backoffice.base_url' => 'https://lk.test',
            'bitrix.webhook' => 'https://b24.test/rest/1/token/',
        ]);
    }

    /** Поддельные ответы API ЛК и Битрикс24. */
    private function fakeApis(bool $bitrixDown = false): void
    {
        $list = fn (string $key, array $items) => Http::response(['success' => true, 'total_pages' => 1, $key => $items]);

        Http::fake(function (Request $request) use ($list, $bitrixDown) {
            $url = urldecode($request->url());

            // Ответы Битрикс24 (вебхук).
            if (str_contains($url, 'b24.test')) {
                if ($bitrixDown) {
                    return Http::response(['error' => 'ERR', 'error_description' => 'недоступен'], 500);
                }

                return str_contains($url, 'user.get')
                    ? Http::response(['result' => [['ID' => '7', 'NAME' => 'Иван', 'LAST_NAME' => 'Петров']]])
                    : Http::response(['result' => [['ID' => '500', 'UF_USER_ID_LK' => '10', 'ASSIGNED_BY_ID' => '7']]]);
            }

            // Ответы личного кабинета.
            return match (true) {
                str_contains($url, '/users/') => Http::response(['user' => ['utm_referrers' => [['utm_partner' => 'p1', 'utm_content' => 'banner']]]]),
                str_contains($url, '/users?') => $list('users', [
                    ['id' => 10, 'surname' => 'Тестов', 'name' => 'Тест', 'created_at' => '2026-12-05T10:00:00+03:00', 'birthday' => '09.01.1980', 'main_phone_full_str' => '7:9030000000'],
                    ['id' => 11, 'surname' => 'Старый', 'created_at' => '2026-11-01T10:00:00+03:00'],
                ]),
                str_contains($url, 'kind]=bo_origin') => $list('claims', [
                    ['id' => 1, 'user_id' => 10, 'status' => 'done', 'inner_code' => 'A-1', 'created_at' => '2026-12-06T10:00:00+03:00', 'data' => ['contract_inner_code' => '82065']],
                    ['id' => 2, 'user_id' => 99, 'status' => 'in_queue'],
                ]),
                str_contains($url, '/claims') => $list('claims', []),
                str_contains($url, '/contracts') => $list('contracts', [['id' => 3, 'contract_owner_id' => 10, 'kind' => 'broking', 'inner_code' => '82065', 'signed_at' => '2026-12-07T00:00:00+03:00']]),
                str_contains($url, 'brief_results') => $list('brief_results', [['user_id' => 10, 'state' => true]]),
                default => $list('utm_referrers', [['user_id' => 10, 'utm_source' => 'yandex', 'created_at' => '2026-12-05']]),
            };
        });
    }

    /** Запрос данных отчёта от имени авторизованного пользователя. */
    private function report(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs(User::factory()->create())
            ->getJson('/reports/lk-users/data?from=2026-12-01&to=2026-12-23');
    }

    /** Данные ЛК и Битрикс24 корректно объединяются в одном клиенте. */
    public function test_report_merges_lk_and_bitrix(): void
    {
        $this->fakeApis();

        $this->report()->assertOk()
            ->assertJsonCount(1, 'clients')
            ->assertJsonPath('clients.0.b24', 500)
            ->assertJsonPath('clients.0.permanent', 'Петров Иван')
            ->assertJsonPath('clients.0.birth', '1980-01-09')
            ->assertJsonPath('clients.0.phone', '+7 (903) 000-00-00')
            ->assertJsonPath('clients.0.source', 'yandex')
            ->assertJsonPath('clients.0.partner', 'p1')
            ->assertJsonPath('clients.0.test', 'Да')
            ->assertJsonCount(1, 'dbo')
            ->assertJsonPath('dbo.0.status', 'Исполнена')
            ->assertJsonPath('dbo.0.contract', '82065')
            ->assertJsonPath('dbo.0.contractDate', '2026-12-07')
            ->assertJsonPath('warnings', []);
    }

    /** При недоступном Битрикс24 отчёт не падает, а пишет предупреждение. */
    public function test_report_survives_bitrix_failure(): void
    {
        $this->fakeApis(bitrixDown: true);

        $response = $this->report()->assertOk()->assertJsonPath('clients.0.b24', '');
        $this->assertStringContainsString('Битрикс24', $response->json('warnings.0'));
    }

    /** Гости не имеют доступа: страница — редирект на login, данные — 401. */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/reports/lk-users')->assertRedirect(route('login'));

        $this->getJson('/reports/lk-users/data?from=2026-12-01&to=2026-12-23')->assertUnauthorized();
    }
}
