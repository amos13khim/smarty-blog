<?php

declare(strict_types=1);

namespace Blog\Application;

interface LatestArticles
{
    /** @return list<CategorySection> */
    public function byCategory(int $perCategory): array;
}
