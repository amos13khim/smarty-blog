<?php

declare(strict_types=1);

namespace Blog\Application;

interface ArticleViews
{
    public function recordOnce(int $articleId): void;
}
