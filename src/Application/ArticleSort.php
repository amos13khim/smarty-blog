<?php

declare(strict_types=1);

namespace Blog\Application;

enum ArticleSort: string
{
    case Date = 'date';
    case Views = 'views';
}
