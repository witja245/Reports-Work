<?php

namespace App\Console\Commands;

use App\Services\Diagnostics\ConnectionsProbe;
use Illuminate\Console\Command;

/**
 * Проверка доступа к API личного кабинета.
 *
 * Показывает ключи и статусы ответов (без значений персональных данных).
 * Сама логика проверки вынесена в ConnectionsProbe.
 */
class ReportProbe extends Command
{
    protected $signature = 'report:probe';

    protected $description = 'Показать ключи и статусы из реального API личного кабинета (без значений персональных данных)';

    public function handle(ConnectionsProbe $probe): int
    {
        // Обходим результаты проверки и выводим их в консоль.
        foreach ($probe->lk() as $title => $result) {
            $this->info("== {$title}");

            if (!$result['ok']) {
                $this->error($result['message']);
                continue;
            }

            $this->line('Записей в ответе: ' . $result['records']);
            $this->line(implode(', ', $result['keys']));

            if ($result['statuses']) {
                $this->line('Статусы: ' . implode(', ', $result['statuses']));
            }
        }

        return self::SUCCESS;
    }
}
