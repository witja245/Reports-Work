<?php

namespace App\Support\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool  has(string $key)
 * @method static array all()
 * @method static void  set(string $key, string $value)
 * @method static void  forget(string $key)
 *
 * @see \App\Services\Settings
 */
class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \App\Services\Settings::class;
    }
}
