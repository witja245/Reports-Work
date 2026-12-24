<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BitrixAppToken;
use App\Models\User;
use App\Services\Bitrix\BitrixClient;
use App\Support\Facades\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * SSO-вход через локальное приложение Битрикс24.
 *
 * Битрикс24 открывает приложение POST-запросом и передаёт токены сотрудника
 * (AUTH_ID, member_id, APPLICATION_TOKEN). По AUTH_ID определяем сотрудника
 * через user.current и логиним его в Laravel без пароля.
 *
 * Маршрут-обработчик закрыт от CSRF (см. bootstrap/app.php), так как
 * Битрикс24 шлёт POST без токена формы.
 */
class BitrixSsoController extends Controller
{
    public function __construct(private readonly BitrixClient $bitrix)
    {
    }

    public function entry(Request $request): RedirectResponse
    {
        $memberId = (string) $request->input('member_id');
        $appToken = (string) $request->input('APPLICATION_TOKEN');
        $authId   = (string) $request->input('AUTH_ID');
        $domain   = (string) $request->input('DOMAIN');

        // Страницу открыли напрямую в браузере (не из Битрикс24) — обычный вход.
        if ($authId === '') {
            return redirect()->route('login');
        }

        // Проверяем, что запрос пришёл от Битрикс24.
        $this->verifyApplicationToken($memberId, $appToken);

        // Определяем сотрудника, открывшего приложение.
        // REST вызываем напрямую на портал (https://{DOMAIN}/rest/): присылаемый Битрикс24
        // SERVER_ENDPOINT (oauth.bitrix24.tech) из сети сервера часто недоступен.
        $restEndpoint = 'https://' . $domain . '/rest/';
        $b24 = $this->bitrix->currentUser($authId, $restEndpoint);
        $b24Id = (int) ($b24['ID'] ?? 0);
        if ($b24Id === 0) {
            abort(502, 'Битрикс24 не вернул данные сотрудника');
        }

        $user = $this->resolveUser($b24Id, $b24);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('reports.lk-users');
    }

    /**
     * Проверка источника запроса по APPLICATION_TOKEN (эталон хранится по member_id).
     * Первому запросу доверяем и сохраняем эталон (trust-on-first-use).
     */
    private function verifyApplicationToken(string $memberId, string $appToken): void
    {
        if ($memberId === '' || $appToken === '') {
            abort(403, 'Не переданы данные авторизации Битрикс24');
        }

        // Фиксированные значения из БД/.env имеют приоритет.
        if (Settings::get('bitrix.app.member_id')) {
            abort_unless(
                hash_equals((string) Settings::get('bitrix.app.member_id'), $memberId),
                403,
                'Портал не соответствует ожидаемому',
            );
        }

        if (Settings::get('bitrix.app.token')) {
            abort_unless(
                hash_equals((string) Settings::get('bitrix.app.token'), $appToken),
                403,
                'Источник запроса не подтверждён',
            );

            return;
        }

        $stored = BitrixAppToken::where('member_id', $memberId)->first();

        if ($stored === null) {
            BitrixAppToken::create(['member_id' => $memberId, 'application_token' => $appToken]);

            return;
        }

        abort_unless(
            hash_equals($stored->application_token, $appToken),
            403,
            'Источник запроса не подтверждён',
        );
    }

    /** Мапит сотрудника Битрикс24 на пользователя Laravel (создаёт при необходимости). */
    private function resolveUser(int $b24Id, array $b24): User
    {
        $name  = trim(($b24['LAST_NAME'] ?? '') . ' ' . ($b24['NAME'] ?? ''));
        $email = (string) ($b24['EMAIL'] ?? '');

        $user = User::where('bitrix_id', $b24Id)->first();

        if ($user === null && $email !== '') {
            $user = User::where('email', $email)->first();
            $user?->update(['bitrix_id' => $b24Id]);
        }

        if ($user === null) {
            $user = User::create([
                'name'      => $name !== '' ? $name : "Битрикс24 #{$b24Id}",
                'email'     => $email !== '' ? $email : "b24_{$b24Id}@local",
                'password'  => Str::random(40),
                'bitrix_id' => $b24Id,
            ]);
        } elseif ($name !== '' && $user->name !== $name) {
            $user->update(['name' => $name]);
        }

        return $user;
    }
}
