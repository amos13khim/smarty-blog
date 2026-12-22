<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Infrastructure\PdoArticleRepository;
use Blog\Infrastructure\PdoRelatedArticles;
use Blog\Infrastructure\SessionArticleViews;
use Blog\Presentation\ArticleController;
use Blog\Presentation\HttpError;
use Blog\Presentation\Templates;
use PDOException;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
final class ArticlePageTest extends MySqlTestCase
{
    private ArticleController $controller;
    private PdoArticleRepository $articles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->articles = new PdoArticleRepository($this->db);
        $this->controller = new ArticleController(
            $this->articles,
            new SessionArticleViews($this->articles),
            new PdoRelatedArticles($this->db),
            Templates::create(),
        );

        $this->db->exec(<<<'SQL'
            INSERT INTO categories (id, name, description) VALUES
                (301, 'Кофе & чай', 'Напитки'), (302, 'Дом', 'Интерьер')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO articles (id, title, description, body, image_path, published_at, views) VALUES
                (301, 'Кофе дома', 'Выбор зёрен', 'Первый абзац.\r\n\r\n<em>Второй</em>',
                 '/images/beans.jpg', '2022-03-10', 12),
                (302, 'Кухня', '', '', '/images/kitchen.jpg', '2022-04-01', 0),
                (303, 'Черновик', '', '', '/images/cafe.jpg', '2999-01-01', 0)
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO article_category (article_id, category_id) VALUES
                (301, 301), (301, 302), (302, 302), (303, 301)
            SQL);
    }

    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 301 AND 303');
        $this->db->exec('DELETE FROM categories WHERE id BETWEEN 301 AND 302');
    }

    public function testArticleShowsAllCategoriesParagraphsAndUpdatedCount(): void
    {
        $html = $this->controller->show(301, countView: true);

        self::assertSame(PHP_SESSION_NONE, session_status());
        self::assertStringContainsString('<h1>Кофе дома</h1>', $html);
        self::assertStringContainsString('Выбор зёрен', $html);
        self::assertMatchesRegularExpression('~src="/images/beans.jpg" alt="[^"]+"~', $html);
        self::assertStringContainsString('10 марта 2022', $html);
        self::assertStringContainsString('href="/categories/301">Кофе &amp; чай</a>', $html);
        self::assertStringContainsString('href="/categories/302">Дом</a>', $html);
        self::assertStringContainsString('<p>Первый абзац.</p>', $html);
        self::assertStringContainsString('<p>&lt;em&gt;Второй&lt;/em&gt;</p>', $html);
        self::assertMatchesRegularExpression('~Просмотры</span>\s+13\s+</span>~u', $html);
    }

    public function testRelatedCardDoesNotCountAsAViewOfTheOtherArticle(): void
    {
        $html = $this->controller->show(301, countView: true);

        self::assertStringContainsString('Похожие статьи', $html);
        self::assertSame(1, substr_count($html, 'href="/articles/'));
        self::assertStringContainsString('href="/articles/302"', $html);
        self::assertSame(0, $this->articles->findPublished(302)?->views);
    }

    public function testOnlyPublishedArticleHasNoRecommendationsSection(): void
    {
        $this->db->exec("UPDATE articles SET published_at = '2999-01-01' WHERE id = 302");
        $html = $this->controller->show(301, countView: true);

        self::assertStringNotContainsString('Похожие статьи', $html);
        self::assertStringNotContainsString('href="/articles/', $html);
    }

    public function testEachArticleCountsOncePerSession(): void
    {
        $this->controller->show(301, countView: true);
        $this->controller->show(302, countView: true);
        $this->controller->show(301, countView: true);
        self::assertSame(13, $this->articles->findPublished(301)?->views);
        self::assertSame(1, $this->articles->findPublished(302)?->views);

        session_id('');
        $this->controller->show(301, countView: true);
        self::assertSame(14, $this->articles->findPublished(301)?->views);
    }

    public function testHeadDoesNotCountOrStartASession(): void
    {
        $this->controller->show(301, countView: false);
        self::assertSame('', session_id());
        self::assertSame(12, $this->articles->findPublished(301)?->views);
    }

    public function testMissingAndFutureArticlesAreNotCounted(): void
    {
        foreach ([303, 304] as $id) {
            try {
                $this->controller->show($id, countView: true);
                self::fail('Ожидалась ошибка 404.');
            } catch (HttpError $error) {
                self::assertSame(404, $error->status);
            }
        }

        self::assertSame(0, $this->query('SELECT views FROM articles WHERE id = 303')->fetchColumn());
        $this->db->exec("UPDATE articles SET published_at = '2022-05-01' WHERE id = 303");
        $this->controller->show(303, countView: true);
        self::assertSame(1, $this->articles->findPublished(303)?->views);
    }

    public function testFailedIncrementCanBeRetriedInTheSameSession(): void
    {
        // Переполнение INT UNSIGNED заставит MySQL отклонить обновление счётчика.
        $this->db->exec('UPDATE articles SET views = 4294967295 WHERE id = 301');
        try {
            $this->controller->show(301, countView: true);
            self::fail('MySQL должен отклонить переполнение.');
        } catch (PDOException $error) {
            self::assertSame('22003', $error->getCode());
        }

        self::assertSame(PHP_SESSION_NONE, session_status());
        $this->db->exec('UPDATE articles SET views = 12 WHERE id = 301');
        $this->controller->show(301, countView: true);
        self::assertSame(13, $this->articles->findPublished(301)?->views);
    }
}
