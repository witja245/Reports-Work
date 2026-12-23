<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Создание или обновление пользователя для входа в отчёты.
 *
 * Повторный запуск с тем же email обновляет имя и пароль существующего пользователя.
 */
class ReportMakeUser extends Command
{
    protected $signature = 'report:make-user {email} {--name=Отчёт} {--password=}';

    protected $description = 'Создать (или обновить пароль) пользователя для входа в отчёты';

    public function handle(): int
    {
        $email = $this->argument('email');

        // Если пароль не передан через --password, спрашиваем скрытым вводом.
        $password = $this->option('password') ?: $this->secret('Пароль');
        $name = $this->option('name');

        if ($password === '' || $password === null) {
            $this->error('Пароль не может быть пустым.');

            return self::FAILURE;
        }

        // updateOrCreate: найден по email — обновит, не найден — создаст.
        // Поле password имеет каст 'hashed', поэтому хешируется автоматически.
        User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );

        $this->info("Пользователь {$email} готов. Вход по почте и паролю.");

        return self::SUCCESS;
    }
}
