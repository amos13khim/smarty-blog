<?php

declare(strict_types=1);

namespace Blog\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

final class Article
{
    /** @param list<Category> $categories */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $description,
        public readonly string $body,
        public readonly string $imagePath,
        public readonly DateTimeImmutable $publishedAt,
        public readonly array $categories,
        public readonly int $views = 0,
    ) {
        if ($id < 1) {
            throw new InvalidArgumentException('Идентификатор статьи должен быть положительным.');
        }

        if (trim($title) === '') {
            throw new InvalidArgumentException('У статьи должен быть заголовок.');
        }

        if ($categories === []) {
            throw new InvalidArgumentException('Выберите хотя бы одну категорию.');
        }

        $categoryIds = array_map(static fn (Category $category): int => $category->id, $categories);
        if (count($categoryIds) !== count(array_unique($categoryIds))) {
            throw new InvalidArgumentException('Категории статьи не должны повторяться.');
        }

        if ($views < 0) {
            throw new InvalidArgumentException('Число просмотров не может быть отрицательным.');
        }
    }
}
