<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Domain\Category;
use Blog\Infrastructure\MySqlConnection;
use Blog\Infrastructure\PdoArticleRepository;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use Tests\ArticleFixture;

final class PdoArticleRepositoryTest extends TestCase
{
    private PDO $db;
    private PdoArticleRepository $articles;
    private Category $coffee;
    private Category $equipment;

    protected function setUp(): void
    {
        $this->db = MySqlConnection::connect();
        $this->clearFixtures();
        $this->articles = new PdoArticleRepository($this->db);
        $this->coffee = new Category(3, 'Кофе', 'Всё о кофе');
        $this->equipment = new Category(7, 'Техника', 'Кухонная техника');

        $insert = $this->db->prepare('INSERT INTO categories (id, name, description) VALUES (?, ?, ?)');
        foreach ([$this->coffee, $this->equipment] as $category) {
            $insert->execute([$category->id, $category->name, $category->description]);
        }
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
    }

    private function clearFixtures(): void
    {
        self::assertSame('blog_test', $this->query('SELECT DATABASE()')->fetchColumn());
        $this->db->exec('DELETE FROM articles WHERE id = 42');
        $this->db->exec('DELETE FROM categories WHERE id IN (3, 7)');
    }

    private function query(string $sql): PDOStatement
    {
        $statement = $this->db->query($sql);
        self::assertInstanceOf(PDOStatement::class, $statement);

        return $statement;
    }

    public function testOneArticleCanBelongToTwoCategories(): void
    {
        $article = ArticleFixture::make([$this->coffee, $this->equipment], views: 12);
        $this->articles->add($article);

        $row = $this->query('SELECT * FROM articles WHERE id = 42')->fetch();
        self::assertSame([
            'id' => $article->id,
            'title' => $article->title,
            'description' => $article->description,
            'body' => $article->body,
            'image_path' => $article->imagePath,
            'published_at' => '2026-03-10 09:15:00',
            'views' => 12,
        ], $row);

        $links = $this->query('SELECT category_id FROM article_category WHERE article_id = 42 ORDER BY category_id');
        self::assertSame([3, 7], $links->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testMissingSecondCategoryRollsBackArticleAndFirstLink(): void
    {
        $missing = new Category(99, 'Книги', 'Книги о кофе');

        try {
            $this->articles->add(ArticleFixture::make([$this->coffee, $missing]));
            self::fail('MySQL принял ссылку на несуществующую категорию.');
        } catch (PDOException $error) {
            self::assertSame(1452, $error->errorInfo[1] ?? null);
        }

        self::assertFalse($this->db->inTransaction());
        self::assertSame(0, $this->query('SELECT COUNT(*) FROM articles WHERE id = 42')->fetchColumn());
        self::assertSame(0, $this->query('SELECT COUNT(*) FROM article_category WHERE article_id = 42')->fetchColumn());
    }

    public function testDatabaseRejectsDuplicateLink(): void
    {
        $this->articles->add(ArticleFixture::make([$this->coffee]));

        $this->expectException(PDOException::class);
        $this->expectExceptionCode(23000);
        $this->db->exec('INSERT INTO article_category (article_id, category_id) VALUES (42, 3)');
    }

    public function testCategoryInUseCannotBeDeleted(): void
    {
        $this->articles->add(ArticleFixture::make([$this->coffee]));

        $this->expectException(PDOException::class);
        $this->expectExceptionCode(23000);
        $this->db->exec('DELETE FROM categories WHERE id = 3');
    }

    public function testDeletingArticleRemovesLinksButKeepsCategories(): void
    {
        $this->articles->add(ArticleFixture::make([$this->coffee, $this->equipment]));
        $this->db->exec('DELETE FROM articles WHERE id = 42');

        self::assertSame(0, $this->query('SELECT COUNT(*) FROM article_category WHERE article_id = 42')->fetchColumn());
        self::assertSame(2, $this->query('SELECT COUNT(*) FROM categories WHERE id IN (3, 7)')->fetchColumn());
    }
}
