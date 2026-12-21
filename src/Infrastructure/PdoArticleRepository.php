<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Domain\Article;
use Blog\Domain\ArticleRepository;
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
