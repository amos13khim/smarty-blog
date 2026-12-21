<?php

declare(strict_types=1);

namespace Blog\Presentation;

use Blog\Application\LatestArticles;
use Smarty\Smarty;

final class HomeController
{
    private const ARTICLES_PER_CATEGORY = 3;

    public function __construct(
        private readonly LatestArticles $articles,
        private readonly Smarty $smarty,
    ) {
    }

    public function show(): string
    {
        $sections = $this->articles->byCategory(self::ARTICLES_PER_CATEGORY);
        $this->smarty->assign('sections', $sections);

        return $this->smarty->fetch('home.tpl');
    }
}
