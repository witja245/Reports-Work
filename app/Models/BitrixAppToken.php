<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Эталон APPLICATION_TOKEN локального приложения Битрикс24.
 *
 * Хранится по одному на портал (member_id). Используется для проверки,
 * что запрос открытия приложения действительно пришёл от Битрикс24.
 */
#[Fillable(['member_id', 'application_token'])]
class BitrixAppToken extends Model
{
    protected $table = 'bitrix_app_tokens';
}
