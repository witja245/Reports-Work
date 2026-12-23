<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Тесты SSO-входа через локальное приложение Битрикс24.
 *
 * Битрикс24 подменяется через Http::fake (user.current), поэтому тесты не ходят в сеть.
 */
class BitrixSsoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['bitrix.timeout' => 5]);
    }

    /** POST, которым Битрикс24 открывает приложение (обработчик /bitrix-app). */
    private function open(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        $payload = array_merge([
            'member_id'         => 'portal1',
            'APPLICATION_TOKEN' => 'app-token-123',
            'AUTH_ID'           => 'auth-abc',
            'DOMAIN'            => 'portal.bitrix24.ru',
            'SERVER_ENDPOINT'   => 'https://b24.test/rest/',
        ], $overrides);

        Http::fake([
            'https://b24.test/*' => Http::response([
                'result' => ['ID' => '7', 'NAME' => 'Иван', 'LAST_NAME' => 'Петров', 'EMAIL' => 'ivan@example.com'],
            ]),
        ]);

        return $this->post('/bitrix-app', $payload);
    }

    /** Сотрудник Б24 логинится без пароля и попадает в отчёт; эталон токена сохраняется. */
    public function test_sso_logs_in_user_and_redirects_to_report(): void
    {
        $this->open()->assertRedirect(route('reports.lk-users'));

        $this->assertDatabaseHas('users', ['email' => 'ivan@example.com', 'bitrix_id' => 7]);
        $this->assertDatabaseHas('bitrix_app_tokens', ['member_id' => 'portal1', 'application_token' => 'app-token-123']);
    }

    /** Прямой заход в браузере без токенов ведёт на обычную форму входа. */
    public function test_direct_open_without_tokens_redirects_to_login(): void
    {
        $this->get('/bitrix-app')->assertRedirect(route('login'));
    }

    /** Несовпадающий APPLICATION_TOKEN отклоняется. */
    public function test_mismatched_application_token_is_forbidden(): void
    {
        $this->open(); // первый запрос — доверяем и сохраняем эталон

        $this->open(['APPLICATION_TOKEN' => 'wrong-token'])->assertForbidden();
    }
}
