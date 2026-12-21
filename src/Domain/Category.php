<?php

declare(strict_types=1);

namespace Blog\Domain;

use InvalidArgumentException;

final class Category
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $description,
    ) {
        if ($id < 1) {
            throw new InvalidArgumentException('Идентификатор категории должен быть положительным.');
        }

        if (trim($name) === '') {
            throw new InvalidArgumentException('У категории должно быть название.');
        }
    }
}
