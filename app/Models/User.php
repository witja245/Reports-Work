<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Пользователь приложения (вход в отчёты).
 *
 * Поля: name, email, password (хешируется кастом 'hashed'), bitrix_id — ID сотрудника
 * Битрикс24 для SSO-входа, is_admin — доступ к настройкам и диагностике соединений.
 */
#[Fillable(['name', 'email', 'password', 'bitrix_id', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Приведение типов атрибутов.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            // Пароль хешируется автоматически при записи значения.
            'password' => 'hashed',
            // Флаг администратора: страница настроек и диагностика соединений.
            'is_admin' => 'boolean',
        ];
    }
}
