<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Настройки приложения, хранящиеся в БД (таблица settings).
 *
 * Значение из БД имеет приоритет над config()/.env. Кешируется целиком
 * и сбрасывается при каждом изменении (set/forget).
 */
class Settings
{
    private const CACHE_KEY = 'settings.all';

    /** @return array<string,string> [key => value] */
    public function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );
    }

    /**
     * Значение настройки: БД → $default → config(key).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        return $default ?? config($key);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function set(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget(self::CACHE_KEY);
    }

    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();

        Cache::forget(self::CACHE_KEY);
    }
}
