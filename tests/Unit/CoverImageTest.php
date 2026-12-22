<?php

declare(strict_types=1);

namespace Tests\Unit;

use Blog\Domain\Article;
use Blog\Presentation\CoverImage;
use PHPUnit\Framework\TestCase;

final class CoverImageTest extends TestCase
{
    public function testEveryDemoCoverHasADescription(): void
    {
        /** @var array{articles: list<Article>, ...} $demo */
        $demo = require dirname(__DIR__, 2) . '/database/demo.php';

        foreach ($demo['articles'] as $article) {
            $cover = CoverImage::fromPath($article->imagePath);
            self::assertNotNull($cover, $article->imagePath);
            self::assertNotSame('', trim($cover->alt), $article->imagePath);
        }
    }

    public function testMissingOrExternalFilesAreNotUsedAsCovers(): void
    {
        self::assertNull(CoverImage::fromPath('/images/missing.jpg'));
        self::assertNull(CoverImage::fromPath('https://example.org/beans.jpg'));
        self::assertNull(CoverImage::fromPath('/images/../images/beans.jpg'));
    }
}
