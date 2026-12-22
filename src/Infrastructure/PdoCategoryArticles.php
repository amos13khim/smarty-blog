<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Application\ArticleCard;
use Blog\Application\ArticleSort;
use Blog\Application\CategoryArticles;
use Blog\Application\CategoryPage;
use Blog\Domain\Category;
use PDO;

/** @phpstan-import-type CardRow from ArticleCardMapper */
final class PdoCategoryArticles implements CategoryArticles
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function page(int $categoryId, ArticleSort $sort, int $page): ?CategoryPage
    {
        $statement = $this->db->prepare(<<<'SQL'
            SELECT c.name, c.description, COUNT(a.id) AS total, UTC_TIMESTAMP() AS as_of
            FROM categories c
            LEFT JOIN article_category ac ON ac.category_id = c.id
            LEFT JOIN articles a ON a.id = ac.article_id AND a.published_at <= UTC_TIMESTAMP()
            WHERE c.id = :category
            GROUP BY c.id
            SQL);
        $statement->execute(['category' => $categoryId]);

        /** @var array{name: string, description: string, total: int, as_of: string}|false $row */
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        $totalPages = max(1, (int) ceil($row['total'] / CategoryPage::PER_PAGE));
        if ($page < 1 || $page > $totalPages) {
            return null;
        }

        $category = new Category($categoryId, $row['name'], $row['description']);
        $articles = $row['total'] === 0 ? [] : $this->cards($categoryId, $sort, $page, $row['as_of']);

        return new CategoryPage($category, $articles, $page, $totalPages);
    }

    /** @return list<ArticleCard> */
    private function cards(int $categoryId, ArticleSort $sort, int $page, string $asOf): array
    {
        $order = match ($sort) {
            ArticleSort::Date => 'a.published_at DESC, a.id DESC',
            ArticleSort::Views => 'a.views DESC, a.published_at DESC, a.id DESC',
        };

        $statement = $this->db->prepare(<<<SQL
            SELECT a.id, a.title, a.description, a.image_path, a.published_at, a.views
            FROM article_category ac
            JOIN articles a ON a.id = ac.article_id
            WHERE ac.category_id = :category AND a.published_at <= :as_of
            ORDER BY {$order}
            LIMIT :limit OFFSET :offset
            SQL);
        $statement->bindValue(':category', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':as_of', $asOf);
        $statement->bindValue(':limit', CategoryPage::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * CategoryPage::PER_PAGE, PDO::PARAM_INT);
        $statement->execute();

        /** @var list<CardRow> $rows */
        $rows = $statement->fetchAll();

        return array_map(ArticleCardMapper::fromRow(...), $rows);
    }
}
