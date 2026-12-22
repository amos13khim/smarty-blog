<?php

declare(strict_types=1);

namespace Blog\Domain;

interface ArticleRepository
{
    public function add(Article $article): void;

    public function findPublished(int $id): ?Article;

    public function incrementViews(int $id): bool;
}
