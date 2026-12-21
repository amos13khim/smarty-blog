<?php

declare(strict_types=1);

namespace Blog\Domain;

interface ArticleRepository
{
    public function add(Article $article): void;
}
