<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Стандартный сидер Laravel: создаёт тестового пользователя.
 * Реальных пользователей для отчётов заводят командой report:make-user.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Заполнение базы тестовыми данными. */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
