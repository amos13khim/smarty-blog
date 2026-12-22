<?php

declare(strict_types=1);

namespace Blog\Presentation;

use DateTimeImmutable;
use Smarty\Smarty;

final class Templates
{
    private const MONTHS = [
        1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
        'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
    ];

    public static function create(): Smarty
    {
        $root = dirname(__DIR__, 2);
        $smarty = new Smarty();
        $smarty->setTemplateDir($root . '/templates');
        $smarty->setCompileDir($root . '/var/smarty');
        $smarty->setEscapeHtml(true);
        $smarty->registerPlugin('modifier', 'local_image', CoverImage::fromPath(...));
        $smarty->registerPlugin('modifier', 'publication_date', self::publicationDate(...));
        $smarty->assign('year', gmdate('Y'));

        return $smarty;
    }

    private static function publicationDate(DateTimeImmutable $date): string
    {
        $month = self::MONTHS[(int) $date->format('n')];

        return $date->format('j') . ' ' . $month . ' ' . $date->format('Y');
    }
}
