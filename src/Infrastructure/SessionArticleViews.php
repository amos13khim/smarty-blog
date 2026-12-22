<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Application\ArticleViews;
use Blog\Domain\ArticleRepository;
use RuntimeException;

final class SessionArticleViews implements ArticleViews
{
    public function __construct(private readonly ArticleRepository $articles)
    {
    }

    public static function prepareForListing(): void
    {
        // Если открыть две статьи из списка в разных вкладках, у них уже будет общая сессия.
        self::startSession(readOnly: true);
    }

    public function recordOnce(int $articleId): void
    {
        self::startSession();
        try {
            // Файловая сессия остаётся заблокированной до записи результата в MySQL.
            $key = 'viewed_article_' . $articleId;
            if (!isset($_SESSION[$key]) && $this->articles->incrementViews($articleId)) {
                $_SESSION[$key] = true;
            }
        } finally {
            session_write_close();
        }
    }

    private static function startSession(bool $readOnly = false): void
    {
        $started = session_start([
            'use_strict_mode' => 1,
            'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax',
            'read_and_close' => $readOnly,
        ]);
        if (!$started) {
            throw new RuntimeException('Не удалось открыть сессию.');
        }
    }
}
