<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Infrastructure\PdoRelatedArticles;
use PHPUnit\Framework\Attributes\DataProvider;

final class RelatedArticlesTest extends MySqlTestCase
{
    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 401 AND 408');
        $this->db->exec('DELETE FROM categories WHERE id BETWEEN 401 AND 403');
    }

    /** @return iterable<string, array{list<array{int, int}>, list<int>}> */
    public static function recommendations(): iterable
    {
        yield 'no matches, newest first' => [
            [],
            [406, 405, 407],
        ];
        yield 'one match and two recent articles' => [
            [[402, 401]],
            [402, 406, 405],
        ];
        yield 'two matches and one recent article' => [
            [[402, 401], [402, 402], [403, 401]],
            [402, 403, 406],
        ];
        yield 'shared categories outrank date, id breaks a tie' => [
            [[402, 401], [402, 402], [403, 401], [404, 402]],
            [402, 404, 403],
        ];
        yield 'only the top three matches' => [
            [[402, 401], [402, 402], [403, 401], [404, 402], [407, 402]],
            [402, 407, 404],
        ];
    }

    /**
     * @param list<array{int, int}> $links
     * @param list<int> $expectedIds
     */
    #[DataProvider('recommendations')]
    public function testRelatedArticlesAreRankedAndFilledWithRecentPosts(array $links, array $expectedIds): void
    {
        $this->insertFixtures();
        $insert = $this->db->prepare('INSERT INTO article_category (article_id, category_id) VALUES (?, ?)');
        foreach ($links as $link) {
            $insert->execute($link);
        }

        $cards = (new PdoRelatedArticles($this->db))->forArticle(401, 3);

        self::assertSame($expectedIds, array_column($cards, 'id'));
    }

    private function insertFixtures(): void
    {
        $this->db->exec(<<<'SQL'
            INSERT INTO categories (id, name, description) VALUES
                (401, 'Кофе', ''), (402, 'Дом', ''), (403, 'Фотография', '')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO articles (id, title, description, body, image_path, published_at) VALUES
                (401, 'Текущая статья', '', '', '/images/kitchen.jpg', '2025-01-01'),
                (402, 'Чашка',          '', '', '/images/cafe.jpg',    '2021-01-01'),
                (403, 'Зёрна',          '', '', '/images/beans.jpg',   '2022-01-01'),
                (404, 'Стулья',         '', '', '/images/chairs.jpg',  '2022-01-01'),
                (405, 'Луна',           '', '', '/images/moon.jpg',    '2024-01-01'),
                (406, 'Туман',          '', '', '/images/mist.jpg',    '2024-01-01'),
                (407, 'Натюрморт',      '', '', '/images/sofa.jpg',    '2023-01-01'),
                (408, 'Будущая статья', '', '', '/images/filter.jpg',  '2999-01-01')
            SQL);
        $this->db->exec(<<<'SQL'
            INSERT INTO article_category (article_id, category_id) VALUES
                (401, 401), (401, 402), (408, 401), (408, 402),
                (402, 403), (403, 403), (404, 403), (405, 403), (406, 403), (407, 403)
            SQL);
    }
}
