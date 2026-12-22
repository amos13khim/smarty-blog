<?php

declare(strict_types=1);

use Blog\Infrastructure\MySqlConnection;
use Blog\Infrastructure\PdoArticleRepository;
use Blog\Infrastructure\PdoCategoryArticles;
use Blog\Infrastructure\PdoLatestArticles;
use Blog\Infrastructure\PdoRelatedArticles;
use Blog\Infrastructure\SessionArticleViews;
use Blog\Presentation\ArticleController;
use Blog\Presentation\CategoryController;
use Blog\Presentation\HomeController;
use Blog\Presentation\HttpError;
use Blog\Presentation\Templates;

require dirname(__DIR__) . '/vendor/autoload.php';

set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    http_response_code(500);
    echo 'Страница временно недоступна. Попробуйте обновить её позже.';
});

$smarty = Templates::create();

try {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = is_string($uri) ? explode('?', $uri, 2)[0] : '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD');
        throw new HttpError(405, 'Этот способ запроса не поддерживается.');
    }

    if (preg_match('~\A/articles/([1-9][0-9]{0,9})\z~', $path, $matches)) {
        $db = MySqlConnection::connect();
        $articles = new PdoArticleRepository($db);
        $article = new ArticleController(
            $articles,
            new SessionArticleViews($articles),
            new PdoRelatedArticles($db),
            $smarty,
        );
        echo $article->show((int) $matches[1], countView: $method === 'GET');
        return;
    }

    if ($path === '/') {
        $home = new HomeController(new PdoLatestArticles(MySqlConnection::connect()), $smarty);
        $html = $home->show();
    } elseif (preg_match('~\A/categories/([1-9][0-9]{0,9})\z~', $path, $matches)) {
        $category = new CategoryController(new PdoCategoryArticles(MySqlConnection::connect()), $smarty);
        $html = $category->show((int) $matches[1], $_GET);
    } else {
        throw new HttpError(404, 'Страница не найдена');
    }

    if ($method === 'GET') {
        SessionArticleViews::prepareForListing();
    }
    echo $html;
} catch (HttpError $error) {
    http_response_code($error->status);
    $smarty->assign('status', $error->status);
    $smarty->assign('message', $error->getMessage());
    echo $smarty->fetch('error.tpl');
}
