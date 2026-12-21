<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Domain\Category;
use Blog\Infrastructure\DemoSeeder;
use Blog\Infrastructure\PdoArticleRepository;
use PDO;
use RuntimeException;
use Tests\ArticleFixture;

final class DemoSeederTest extends MySqlTestCase
{
    private DemoSeeder $seeder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seeder = new DemoSeeder($this->db, new PdoArticleRepository($this->db));
    }

    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 1 AND 24 OR id = 42');
        $this->db->exec('DELETE FROM categories WHERE id BETWEEN 1 AND 5 OR id = 7');
    }

    public function testDemoIncludesOverlappingCategoriesAndAnEmptyOne(): void
    {
        self::assertSame(['categories' => 5, 'articles' => 24], $this->seeder->run());

        $counts = $this->query(
            'SELECT c.id, COUNT(ac.article_id)
             FROM categories c
             LEFT JOIN article_category ac ON ac.category_id = c.id
             WHERE c.id BETWEEN 1 AND 5
             GROUP BY c.id ORDER BY c.id'
        );
        self::assertSame([1 => 9, 2 => 7, 3 => 7, 4 => 9, 5 => 0], $counts->fetchAll(PDO::FETCH_KEY_PAIR));

        $articles = $this->query('SELECT COUNT(DISTINCT article_id) FROM article_category WHERE article_id BETWEEN 1 AND 24');
        self::assertSame(24, $articles->fetchColumn());
    }

    public function testSecondRunPreservesViewsAndOtherArticles(): void
    {
        $this->seeder->run();
        $this->db->exec('UPDATE articles SET views = 1234 WHERE id = 1');
        $this->db->exec("INSERT INTO categories (id, name, description) VALUES (7, 'Техника', 'Кухонная техника')");
        $other = ArticleFixture::make([new Category(7, 'Техника', 'Кухонная техника')]);
        (new PdoArticleRepository($this->db))->add($other);

        self::assertSame(['categories' => 0, 'articles' => 0], $this->seeder->run());
        self::assertSame(1234, $this->query('SELECT views FROM articles WHERE id = 1')->fetchColumn());
        self::assertSame($other->title, $this->query('SELECT title FROM articles WHERE id = 42')->fetchColumn());
        self::assertSame(7, $this->query('SELECT category_id FROM article_category WHERE article_id = 42')->fetchColumn());
    }

    public function testIdConflictStopsBeforeAnyInsert(): void
    {
        $this->db->exec("INSERT INTO categories (id, name, description) VALUES (5, 'Кино', 'О фильмах')");

        try {
            $this->seeder->run();
            self::fail('Сидер пропустил конфликт идентификаторов.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('ID 5', $error->getMessage());
        }

        self::assertSame('Кино', $this->query('SELECT name FROM categories WHERE id = 5')->fetchColumn());
        self::assertSame(0, $this->query('SELECT COUNT(*) FROM categories WHERE id BETWEEN 1 AND 4')->fetchColumn());
    }
}
