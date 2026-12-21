<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use PDO;
use RuntimeException;

final class MySqlConnection
{
    public static function connect(): PDO
    {
        $host = self::env('MYSQL_HOST');
        $database = self::env('MYSQL_DATABASE');

        return new PDO(
            "mysql:host={$host};dbname={$database};charset=utf8mb4",
            self::env('MYSQL_USER'),
            self::env('MYSQL_PASSWORD'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        );
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new RuntimeException("Не задана переменная окружения {$name}.");
        }

        return $value;
    }
}
