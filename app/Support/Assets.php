<?php

namespace App\Support;

/**
 * Формирование URL статических ассетов (CSS/JS).
 *
 * На BitrixVM/nginx document root указывает на корень проекта (www), а файлы
 * лежат в public/, поэтому к пути добавляется префикс «public/». Если же
 * document root совпадает с public/ (обычная настройка Laravel / artisan serve),
 * префикс не добавляется.
 */
class Assets
{
    public static function url(string $path): string
    {
        $docRoot = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
        $public = rtrim(str_replace('\\', '/', public_path()), '/');

        $prefix = ($docRoot !== '' && $docRoot === $public) ? '' : 'public/';

        return asset($prefix . ltrim($path, '/'));
    }
}
