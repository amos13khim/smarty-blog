<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Domain\Article;
use Blog\Domain\ArticleRepository;
use Blog\Domain\Category;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class PdoArticleRepository implements ArticleRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function add(Article $article): void
    {
        $this->db->beginTransaction();

        try {
            $this->insertArticle($article);
            $this->linkCategories($article);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function findPublished(int $id): ?Article
    {
        $statement = $this->db->prepare(<<<'SQL'
            SELECT title, description, body, image_path, published_at, views
            FROM articles
            WHERE id = :id AND published_at <= UTC_TIMESTAMP()
            SQL);
        $statement->execute(['id' => $id]);

        /**
         * @var array{
         *     title: string, description: string, body: string,
         *     image_path: string, published_at: string, views: int
         * }|false $row
         */
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new Article(
            id: $id,
            title: $row['title'],
            description: $row['description'],
            body: $row['body'],
            imagePath: $row['image_path'],
            publishedAt: new DateTimeImmutable($row['published_at'], new DateTimeZone('UTC')),
            categories: $this->categoriesFor($id),
            views: $row['views'],
        );
    }

    public function incrementViews(int $id): bool
    {
        $statement = $this->db->prepare(<<<'SQL'
            UPDATE articles SET views = views + 1
            WHERE id = :id AND published_at <= UTC_TIMESTAMP()
            SQL);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /** @return list<Category> */
    private function categoriesFor(int $articleId): array
    {
        $statement = $this->db->prepare(<<<'SQL'
            SELECT c.id, c.name, c.description
            FROM categories c
            JOIN article_category ac ON ac.category_id = c.id
            WHERE ac.article_id = :article
            ORDER BY ac.category_id
            SQL);
        $statement->execute(['article' => $articleId]);

        /** @var list<array{id: int, name: string, description: string}> $rows */
        $rows = $statement->fetchAll();
        $categories = [];
        foreach ($rows as $row) {
            $categories[] = new Category($row['id'], $row['name'], $row['description']);
        }

        return $categories;
    }

    private function insertArticle(Article $article): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO articles (id, title, description, body, image_path, published_at, views)
             VALUES (:id, :title, :description, :body, :image, :published, :views)'
        );
        $statement->execute([
            'id' => $article->id,
            'title' => $article->title,
            'description' => $article->description,
            'body' => $article->body,
            'image' => $article->imagePath,
            'published' => $article->publishedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'views' => $article->views,
        ]);
    }

    private function linkCategories(Article $article): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO article_category (article_id, category_id) VALUES (?, ?)'
        );
        foreach ($article->categories as $category) {
            $statement->execute([$article->id, $category->id]);
        }
    }
}
