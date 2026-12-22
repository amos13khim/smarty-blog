<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Application\ArticleCard;
use Blog\Application\RelatedArticles;
use PDO;

/** @phpstan-import-type CardRow from ArticleCardMapper */
final class PdoRelatedArticles implements RelatedArticles
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** @return list<ArticleCard> */
    public function forArticle(int $articleId, int $limit): array
    {
        $statement = $this->db->prepare(<<<'SQL'
            WITH shared_categories AS (
                SELECT candidate.article_id, COUNT(*) AS matches
                FROM article_category source
                JOIN article_category candidate ON candidate.category_id = source.category_id
                WHERE source.article_id = :source
                GROUP BY candidate.article_id
            )
            SELECT a.id, a.title, a.description, a.image_path, a.published_at, a.views
            FROM articles a
            LEFT JOIN shared_categories sc ON sc.article_id = a.id
            WHERE a.id <> :excluded AND a.published_at <= UTC_TIMESTAMP()
            ORDER BY COALESCE(sc.matches, 0) DESC, a.published_at DESC, a.id DESC
            LIMIT :limit
            SQL);
        $statement->bindValue(':source', $articleId, PDO::PARAM_INT);
        $statement->bindValue(':excluded', $articleId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        /** @var list<CardRow> $rows */
        $rows = $statement->fetchAll();

        return array_map(ArticleCardMapper::fromRow(...), $rows);
    }
}
