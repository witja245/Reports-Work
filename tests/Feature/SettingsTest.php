<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Тесты страницы настроек (ключи/токены/вебхук) и прав доступа.
 */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function user(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    /** Гость не видит настройки. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/settings')->assertRedirect(route('login'));
        $this->post('/settings')->assertRedirect(route('login'));
    }

    /** Обычный пользователь не может ни открыть, ни сохранить настройки. */
    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs($this->user())->get('/settings')->assertForbidden();
        $this->actingAs($this->user())->post('/settings', [])->assertForbidden();
    }

    /** Администратор видит страницу настроек. */
    public function test_admin_can_view_settings_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/settings')
            ->assertOk()
            ->assertSee('Настройки интеграций');
    }

    /** Администратор сохраняет значения в БД (имя поля формы — без точек). */
    public function test_admin_can_save_settings(): void
    {
        $this->actingAs($this->admin())
            ->post('/settings', [
                'backoffice_base_url' => 'https://lk.example.com',
                'backoffice_token'    => 'secret-token',
            ])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('settings', ['key' => 'backoffice.base_url', 'value' => 'https://lk.example.com']);
        $this->assertDatabaseHas('settings', ['key' => 'backoffice.token', 'value' => 'secret-token']);
    }

    /** Пустое поле удаляет значение из БД (возврат к .env). */
    public function test_empty_value_removes_setting(): void
    {
        Setting::create(['key' => 'backoffice.token', 'value' => 'old']);

        $this->actingAs($this->admin())
            ->post('/settings', ['backoffice_token' => ''])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseMissing('settings', ['key' => 'backoffice.token']);
    }
}
