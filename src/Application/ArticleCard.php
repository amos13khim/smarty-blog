<?php

declare(strict_types=1);

namespace Blog\Application;

use DateTimeImmutable;

final class ArticleCard
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $description,
        public readonly string $imagePath,
        public readonly DateTimeImmutable $publishedAt,
        public readonly int $views,
    ) {
    }
}
