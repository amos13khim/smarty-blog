<?php

declare(strict_types=1);

namespace Tests\Unit;

use Blog\Domain\Category;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\ArticleFixture;

final class ArticleTest extends TestCase
{
    public function testOneCategoryIsEnough(): void
    {
        $coffee = new Category(3, 'Кофе', 'Всё о кофе');
        $article = ArticleFixture::make([$coffee]);

        self::assertSame([$coffee], $article->categories);
        self::assertSame(0, $article->views);
    }

    public function testArticleRequiresAtLeastOneCategory(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Выберите хотя бы одну категорию.');

        ArticleFixture::make([]);
    }

    public function testViewsCannotBeNegative(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ArticleFixture::make([new Category(3, 'Кофе', 'Всё о кофе')], views: -1);
    }

    public function testSameCategoryCannotBeAddedTwice(): void
    {
        $coffee = new Category(3, 'Кофе', 'Всё о кофе');
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Категории статьи не должны повторяться.');

        ArticleFixture::make([$coffee, $coffee]);
    }
}
