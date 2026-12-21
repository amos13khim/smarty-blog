<?php

declare(strict_types=1);

use Blog\Infrastructure\MySqlConnection;
use Blog\Infrastructure\PdoLatestArticles;
use Blog\Presentation\HomeController;
use Blog\Presentation\Templates;

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $articles = new PdoLatestArticles(MySqlConnection::connect());
    $home = new HomeController($articles, Templates::create());
    echo $home->show();
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    echo 'Страница временно недоступна. Попробуйте обновить её позже.';
}
