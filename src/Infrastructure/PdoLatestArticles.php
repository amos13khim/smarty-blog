<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Application\CategorySection;
use Blog\Application\LatestArticles;
use PDO;

/** @phpstan-import-type CardRow from ArticleCardMapper */
final class PdoLatestArticles implements LatestArticles
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function byCategory(int $perCategory): array
    {
        $statement = $this->db->prepare(<<<'SQL'
            WITH ranked AS (
                SELECT ac.category_id, ac.article_id,
                       ROW_NUMBER() OVER (
                           PARTITION BY ac.category_id
                           ORDER BY a.published_at DESC, a.id DESC
                       ) AS position_in_category
                FROM article_category ac
                JOIN articles a ON a.id = ac.article_id
                WHERE a.published_at <= UTC_TIMESTAMP()
            )
            SELECT c.id AS category_id, c.name AS category_name,
                   a.id, a.title, a.description, a.image_path, a.published_at, a.views
            FROM ranked r
            JOIN categories c ON c.id = r.category_id
            JOIN articles a ON a.id = r.article_id
            WHERE r.position_in_category <= :limit
            ORDER BY c.id, r.position_in_category
            SQL);
        $statement->bindValue(':limit', $perCategory, PDO::PARAM_INT);
        $statement->execute();

        // FETCH_GROUP использует первый столбец (category_id) как ключ группы.
        /** @var array<int, non-empty-list<CardRow&array{category_name: string, ...}>> $groups */
        $groups = $statement->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
        $sections = [];

        foreach ($groups as $id => $rows) {
            $cards = array_map(ArticleCardMapper::fromRow(...), $rows);
            $sections[] = new CategorySection($id, $rows[0]['category_name'], $cards);
        }

        return $sections;
    }
}
