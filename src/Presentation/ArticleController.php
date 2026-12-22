<?php

declare(strict_types=1);

namespace Blog\Presentation;

use Blog\Application\ArticleViews;
use Blog\Application\RelatedArticles;
use Blog\Domain\ArticleRepository;
use Smarty\Smarty;

final class ArticleController
{
    private const RELATED_LIMIT = 3;

    public function __construct(
        private readonly ArticleRepository $articles,
        private readonly ArticleViews $views,
        private readonly RelatedArticles $relatedArticles,
        private readonly Smarty $smarty,
    ) {
    }

    public function show(int $id, bool $countView): string
    {
        if ($countView) {
            $this->views->recordOnce($id);
        }

        $article = $this->articles->findPublished($id);
        if ($article === null) {
            throw new HttpError(404, 'Статья не найдена');
        }

        $paragraphs = preg_split('/\R(?:\h*\R)+/u', trim($article->body), -1, PREG_SPLIT_NO_EMPTY);
        $this->smarty->assign('article', $article);
        $this->smarty->assign('paragraphs', $paragraphs);
        $this->smarty->assign('related', $this->relatedArticles->forArticle($id, self::RELATED_LIMIT));

        return $this->smarty->fetch('article.tpl');
    }
}
