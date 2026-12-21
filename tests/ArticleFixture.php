<?php

declare(strict_types=1);

namespace Tests;

use Blog\Domain\Article;
use Blog\Domain\Category;
use DateTimeImmutable;

final class ArticleFixture
{
    /** @param list<Category> $categories */
    public static function make(array $categories, int $views = 0): Article
    {
        return new Article(
            id: 42,
            title: 'Как выбрать ручную кофемолку',
            description: 'На что смотреть при покупке.',
            body: 'Начните с размера жерновов.',
            imagePath: '/images/grinder.jpg',
            publishedAt: new DateTimeImmutable('2026-03-10T12:15:00+03:00'),
            categories: $categories,
            views: $views,
        );
    }
}
