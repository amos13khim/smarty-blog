<?php

declare(strict_types=1);

namespace Blog\Application;

interface CategoryArticles
{
    public function page(int $categoryId, ArticleSort $sort, int $page): ?CategoryPage;
}
