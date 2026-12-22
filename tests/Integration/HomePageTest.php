<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Infrastructure\PdoLatestArticles;
use Blog\Presentation\HomeController;
use Blog\Presentation\Templates;

final class HomePageTest extends MySqlTestCase
{
    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 101 AND 105');
        $this->db->exec('DELETE FROM categories WHERE id BETWEEN 101 AND 105');
    }

    public function testEmptyBlogShowsAMessage(): void
    {
        $html = $this->renderHome();

        self::assertStringContainsString('Пока нет статей', $html);
        self::assertStringNotContainsString('Все статьи', $html);
    }

    public function testSectionsContainOnlyTheLatestPublishedArticlesInASingleQuery(): void
    {
        $this->insertFixtures();
        $articles = new PdoLatestArticles($this->db);

        $before = $this->selectCount();
        $sections = $articles->byCategory(3);
        self::assertSame(1, $this->selectCount() - $before);

        self::assertSame([102, 103, 104], array_column($sections, 'id'));
        self::assertSame([102], array_column($sections[0]->articles, 'id'));
        self::assertSame([103, 101], array_column($sections[1]->articles, 'id'));
        self::assertSame([103, 104, 102], array_column($sections[2]->articles, 'id'));
    }

    public function testHomeRendersCardsWithDatesLinksAndEscapedText(): void
    {
        $this->insertFixtures();
        $html = $this->renderHome();

        self::assertSame(3, substr_count($html, 'href="/categories/'));
        self::assertSame(6, substr_count($html, 'href="/articles/'));
        self::assertStringContainsString('href="/categories/102"', $html);
        self::assertStringContainsString('href="/articles/102"', $html);
        self::assertStringContainsString('datetime="2022-01-01">1 января 2022', $html);
        self::assertStringContainsString('Дом &amp; сад', $html);
        self::assertStringContainsString('&lt;Кофе&gt;', $html);
        self::assertStringContainsString('&lt;em&gt;Описание&lt;/em&gt;', $html);
        self::assertMatchesRegularExpression('~src="/images/beans.jpg" alt="[^"]+"~', $html);
        self::assertStringNotContainsString('https://example.org/', $html);
        self::assertStringNotContainsString('Полный текст', $html);
    }

    private function renderHome(): string
    {
        $home = new HomeController(new PdoLatestArticles($this->db), Templates::create());

        return $home->show();
    }

    private function selectCount(): int
    {
        $count = $this->query("SHOW SESSION STATUS LIKE 'Com_select'")->fetchColumn(1);
        self::assertIsNumeric($count);

        return (int) $count;
    }

    private function insertFixtures(): void
    {
        $this->db->exec(<<<'SQL'
            INSERT INTO categories (id, name, description) VALUES
                (101, 'Пустая', ''),
                (102, 'Дом & сад', ''),
                (103, 'Фотография', ''),
                (104, 'Кофе', ''),
                (105, 'Только будущие публикации', '')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO articles (id, title, description, body, image_path, published_at) VALUES
                (101, 'Кружка',   '',                  '',             '/images/cafe.jpg', '2022-01-01'),
                (102, '<Кофе>',   '<em>Описание</em>', 'Полный текст', '/images/beans.jpg', '2022-01-01'),
                (103, 'Зёрна',    '',                  '',             '/images/beans.jpg', '2023-02-01'),
                (104, 'Обжарка',  '',                  '',             'https://example.org/roast.jpg', '2022-12-01'),
                (105, 'В планах', '',                  '',             '/images/cafe.jpg', '2999-01-01')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO article_category (article_id, category_id) VALUES
                (102, 102),
                (101, 103), (103, 103),
                (101, 104), (102, 104), (103, 104), (104, 104), (105, 104),
                (105, 105)
            SQL);
    }
}
