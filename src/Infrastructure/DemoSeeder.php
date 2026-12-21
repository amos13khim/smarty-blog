<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Domain\Article;
use Blog\Domain\ArticleRepository;
use Blog\Domain\Category;
use PDO;
use RuntimeException;

final class DemoSeeder
{
    public function __construct(
        private readonly PDO $db,
        private readonly ArticleRepository $articles,
    ) {
    }

    /** @return array{categories: int, articles: int} */
    public function run(): array
    {
        /** @var array{categories: list<Category>, articles: list<Article>} $data */
        $data = require dirname(__DIR__, 2) . '/database/demo.php';

        $newCategories = $this->missingIds(
            'SELECT id, name FROM categories',
            array_column($data['categories'], 'name', 'id'),
        );
        $newArticles = $this->missingIds(
            'SELECT id, title FROM articles',
            array_column($data['articles'], 'title', 'id'),
        );

        $insert = $this->db->prepare('INSERT INTO categories (id, name, description) VALUES (?, ?, ?)');
        foreach ($data['categories'] as $category) {
            if (isset($newCategories[$category->id])) {
                $insert->execute([$category->id, $category->name, $category->description]);
            }
        }

        foreach ($data['articles'] as $article) {
            if (isset($newArticles[$article->id])) {
                $this->articles->add($article);
            }
        }

        return ['categories' => count($newCategories), 'articles' => count($newArticles)];
    }

    /**
     * @param array<int, string> $expected
     * @return array<int, string>
     */
    private function missingIds(string $query, array $expected): array
    {
        if ($expected === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($expected), '?'));
        $statement = $this->db->prepare("$query WHERE id IN ($placeholders)");
        $statement->execute(array_keys($expected));

        foreach ($statement->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $title) {
            if ($expected[$id] !== $title) {
                throw new RuntimeException("Для «{$expected[$id]}» нужен ID {$id}, но он уже занят.");
            }

            unset($expected[$id]);
        }

        return $expected;
    }
}
