<?php

declare(strict_types=1);

namespace Blog\Application;

final class CategorySection
{
    /** @param non-empty-list<ArticleCard> $articles */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly array $articles,
    ) {
    }
}
