<?php

namespace App\Http\Controllers;

use App\Support\Facades\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Страница настроек (ключи/токены/вебхук) — только для администраторов.
 *
 * Поля описаны в fields(). Значение в БД имеет приоритет над .env;
 * пустое поле при сохранении удаляет значение из БД (возврат к .env).
 */
class SettingsController extends Controller
{
    /** @return array<string, array{label:string, type:string, group:string}> */
    private function fields(): array
    {
        return [
            'backoffice.base_url'  => ['label' => 'Адрес ЛК (base_url)',    'type' => 'text',     'group' => 'Личный кабинет (ЛК)'],
            'backoffice.client_id' => ['label' => 'Client ID ЛК',           'type' => 'password', 'group' => 'Личный кабинет (ЛК)'],
            'backoffice.token'     => ['label' => 'Токен ЛК',               'type' => 'password', 'group' => 'Личный кабинет (ЛК)'],
            'bitrix.webhook'       => ['label' => 'Вебхук Битрикс24',       'type' => 'password', 'group' => 'Битрикс24'],
            'bitrix.portal_url'    => ['label' => 'Адрес портала Битрикс24','type' => 'text',     'group' => 'Битрикс24'],
            'bitrix.app.member_id' => ['label' => 'member_id (приложение)', 'type' => 'text',     'group' => 'Приложение (SSO)'],
            'bitrix.app.token'     => ['label' => 'APPLICATION_TOKEN',      'type' => 'password', 'group' => 'Приложение (SSO)'],
        ];
    }

    public function edit(): View
    {
        $values = [];
        $env = [];
        foreach ($this->fields() as $key => $meta) {
            $values[$key] = Settings::has($key) ? Settings::get($key) : '';
            $env[$key] = (string) config($key, '');
        }

        return view('settings.edit', [
            'fields' => $this->fields(),
            'values' => $values,
            'env'    => $env,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        foreach (array_keys($this->fields()) as $key) {
            $value = trim((string) $request->input($this->fieldName($key)));

            if ($value === '') {
                Settings::forget($key);
            } else {
                Settings::set($key, $value);
            }
        }

        return redirect()->route('settings.edit')->with('status', 'Настройки сохранены.');
    }

    /**
     * Имя поля формы для ключа настройки.
     * Точки в name формы PHP превращает в подчёркивания, а Laravel трактует
     * их как вложенный массив — поэтому ключи с точкой напрямую не работают.
     */
    private function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }
}
