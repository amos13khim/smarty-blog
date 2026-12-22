<?php

declare(strict_types=1);

namespace Blog\Application;

interface RelatedArticles
{
    /** @return list<ArticleCard> */
    public function forArticle(int $articleId, int $limit): array;
}
