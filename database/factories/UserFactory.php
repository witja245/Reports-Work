<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Фабрика тестовых пользователей (используется в тестах).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Закешированный хеш пароля по умолчанию (чтобы не хешировать его на каждого пользователя). */
    protected static ?string $password;

    /**
     * Значения по умолчанию для новой модели пользователя.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // Пароль по умолчанию — «password».
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Состояние «email не подтверждён». */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
