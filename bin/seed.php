<?php

declare(strict_types=1);

use Blog\Infrastructure\DemoSeeder;
use Blog\Infrastructure\MySqlConnection;
use Blog\Infrastructure\PdoArticleRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $db = MySqlConnection::connect();
    $seeder = new DemoSeeder($db, new PdoArticleRepository($db));
    $added = $seeder->run();
    printf("Добавлено категорий: %d, статей: %d.\n", $added['categories'], $added['articles']);
} catch (Throwable $error) {
    fwrite(STDERR, "Не удалось заполнить базу. {$error->getMessage()}\n");
    exit(1);
}
