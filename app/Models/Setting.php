<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Пара «ключ — значение» настроек приложения.
 * Хранит ключи, токены и вебхук, перенесённые из .env (см. App\Services\Settings).
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'settings';
}
