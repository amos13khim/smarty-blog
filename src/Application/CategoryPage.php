<?php

declare(strict_types=1);

namespace Blog\Application;

use Blog\Domain\Category;

final class CategoryPage
{
    public const PER_PAGE = 6;

    /** @param list<ArticleCard> $articles */
    public function __construct(
        public readonly Category $category,
        public readonly array $articles,
        public readonly int $number,
        public readonly int $totalPages,
    ) {
    }
}
