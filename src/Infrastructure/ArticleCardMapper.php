<?php

declare(strict_types=1);

namespace Blog\Infrastructure;

use Blog\Application\ArticleCard;
use DateTimeImmutable;
use DateTimeZone;

/**
 * @phpstan-type CardRow array{
 *     id: int,
 *     title: string,
 *     description: string,
 *     image_path: string,
 *     published_at: string,
 *     views: int,
 *     ...
 * }
 */
final class ArticleCardMapper
{
    /** @param CardRow $row */
    public static function fromRow(array $row): ArticleCard
    {
        return new ArticleCard(
            $row['id'],
            $row['title'],
            $row['description'],
            $row['image_path'],
            new DateTimeImmutable($row['published_at'], new DateTimeZone('UTC')),
            $row['views'],
        );
    }
}
