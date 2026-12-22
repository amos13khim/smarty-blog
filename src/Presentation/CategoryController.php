<?php

declare(strict_types=1);

namespace Blog\Presentation;

use Blog\Application\ArticleSort;
use Blog\Application\CategoryArticles;
use Smarty\Smarty;

final class CategoryController
{
    public function __construct(
        private readonly CategoryArticles $articles,
        private readonly Smarty $smarty,
    ) {
    }

    /** @param array<array-key, mixed> $query */
    public function show(int $categoryId, array $query): string
    {
        $value = $query['sort'] ?? ArticleSort::Date->value;
        $sort = is_string($value) ? ArticleSort::tryFrom($value) : null;
        if ($sort === null) {
            throw new HttpError(400, 'Выберите сортировку по дате или по просмотрам.');
        }

        $number = $query['page'] ?? '1';
        $page = filter_var($number, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false || (string) $page !== $number) {
            throw new HttpError(400, 'Номер страницы должен быть целым числом от 1.');
        }

        $result = $this->articles->page($categoryId, $sort, $page);
        if ($result === null) {
            throw new HttpError(404, 'Страница не найдена');
        }

        $this->smarty->assign('page', $result);
        $this->smarty->assign('sort', $sort->value);
        $this->smarty->assign('numbers', range(max(1, $page - 2), min($result->totalPages, $page + 2)));

        return $this->smarty->fetch('category.tpl');
    }
}
