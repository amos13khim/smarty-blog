<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Infrastructure\PdoCategoryArticles;
use Blog\Presentation\CategoryController;
use Blog\Presentation\HttpError;
use Blog\Presentation\Templates;
use PHPUnit\Framework\Attributes\DataProvider;

final class CategoryPageTest extends MySqlTestCase
{
    private CategoryController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new CategoryController(new PdoCategoryArticles($this->db), Templates::create());
    }

    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 201 AND 209');
        $this->db->exec('DELETE FROM categories WHERE id BETWEEN 201 AND 203');
    }

    public function testDefaultOrderAndPageBoundaryWithEqualPublicationDates(): void
    {
        $this->insertFixtures();
        $first = $this->controller->show(201, []);
        $second = $this->controller->show(201, ['page' => '2']);

        self::assertStringContainsString('<h1>Кофе &amp; чай</h1>', $first);
        self::assertStringContainsString('Готовим дома', $first);
        self::assertStringContainsString('href="?sort=date&amp;page=2"', $first);
        self::assertSame([206, 207, 205, 204, 203, 202], $this->articleIds($first));
        self::assertSame([201], $this->articleIds($second));
        self::assertStringNotContainsString('rel="next"', $second);
    }

    public function testViewOrderIsStableAcrossPagesWithTiedCounts(): void
    {
        $this->insertFixtures();
        $first = $this->controller->show(201, ['sort' => 'views']);
        $second = $this->controller->show(201, ['sort' => 'views', 'page' => '2']);

        self::assertSame([204, 207, 206, 205, 203, 202], $this->articleIds($first));
        self::assertSame([201], $this->articleIds($second));
        self::assertStringContainsString('href="?sort=views&amp;page=2"', $first);
        self::assertStringContainsString('href="?sort=views&amp;page=1"', $second);
        self::assertStringContainsString('href="?sort=date"', $second);
        self::assertStringContainsString('href="?sort=views" aria-current="true"', $second);
    }

    public function testExactlySixPublishedArticlesNeedNoPagination(): void
    {
        $this->insertFixtures();
        $this->db->exec("UPDATE articles SET published_at = '2999-01-02' WHERE id = 201");

        $html = $this->controller->show(201, ['sort' => 'date']);
        self::assertCount(6, $this->articleIds($html));
        self::assertStringNotContainsString('Страницы категории', $html);
    }

    public function testEmptyCategoryAndCategoryWithOnlyFutureArticles(): void
    {
        $this->insertFixtures();
        $empty = $this->controller->show(202, []);
        self::assertStringContainsString('В этой категории пока нет статей', $empty);
        self::assertStringNotContainsString('Сортировка статей', $empty);
        self::assertStringNotContainsString('Страницы категории', $empty);

        $this->db->exec('INSERT INTO article_category (article_id, category_id) VALUES (208, 202)');
        self::assertSame($empty, $this->controller->show(202, []));
    }

    /** @return iterable<string, array{int, array<string, mixed>, int}> */
    public static function invalidRequests(): iterable
    {
        yield 'missing category' => [999, [], 404];
        yield 'past the last page' => [201, ['page' => '3'], 404];
        yield 'empty category, second page' => [202, ['page' => '2'], 404];
        yield 'very large page' => [201, ['page' => (string) PHP_INT_MAX], 404];
        yield 'zero' => [201, ['page' => '0'], 400];
        yield 'negative' => [201, ['page' => '-1'], 400];
        yield 'fraction' => [201, ['page' => '1.5'], 400];
        yield 'overflow' => [201, ['page' => PHP_INT_MAX . '0'], 400];
        yield 'page array' => [201, ['page' => ['1']], 400];
        yield 'unknown order' => [201, ['sort' => 'id'], 400];
        yield 'sort array' => [201, ['sort' => ['date']], 400];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('invalidRequests')]
    public function testInvalidRequests(int $id, array $query, int $status): void
    {
        $this->insertFixtures();
        try {
            $this->controller->show($id, $query);
            self::fail('Ожидалась ошибка HTTP.');
        } catch (HttpError $error) {
            self::assertSame($status, $error->status);
        }
    }

    /** @return list<int> */
    private function articleIds(string $html): array
    {
        preg_match_all('~href="/articles/([0-9]+)"~', $html, $matches);

        return array_map('intval', $matches[1]);
    }

    private function insertFixtures(): void
    {
        $this->db->exec(<<<'SQL'
            INSERT INTO categories (id, name, description) VALUES
                (201, 'Кофе & чай', 'Готовим дома'),
                (202, 'Книги', ''),
                (203, 'Фотография', '')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO articles (id, title, description, body, image_path, published_at, views) VALUES
                (201, 'Чашка',    '', '', '/images/cafe.jpg', '2022-01-01', 10),
                (202, 'Зёрна',    '', '', '/images/cafe.jpg', '2022-01-01', 10),
                (203, 'Капучино', '', '', '/images/cafe.jpg', '2022-02-01', 10),
                (204, 'Фильтр',   '', '', '/images/cafe.jpg', '2022-03-01', 50),
                (205, 'Воронка',  '', '', '/images/cafe.jpg', '2022-04-01', 20),
                (206, 'Чайник',   '', '', '/images/cafe.jpg', '2022-06-01', 20),
                (207, 'Чай',      '', '', '/images/cafe.jpg', '2022-05-01', 25),
                (208, 'Будущая',  '', '', '/images/cafe.jpg', '2999-01-01', 99),
                (209, 'Камера',   '', '', '/images/cafe.jpg', '2022-09-01', 99)
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO article_category (article_id, category_id) VALUES
                (201, 201), (202, 201), (203, 201), (204, 201), (205, 201),
                (206, 201), (207, 201), (208, 201), (206, 203), (209, 203)
            SQL);
    }
}
