<?php

declare(strict_types=1);

use Smarty\Smarty;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$smarty = new Smarty();
$smarty->setTemplateDir($root . '/templates');
$smarty->setCompileDir($root . '/var/smarty');
$smarty->setEscapeHtml(true);
$smarty->display('home.tpl');
