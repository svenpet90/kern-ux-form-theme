<?php

declare(strict_types=1);

use TwigCsFixer\Config\Config;
use TwigCsFixer\File\Finder;

$config = new Config();
$config->setFinder(Finder::create()->in(__DIR__.'/templates'));
$config->setCacheFile(__DIR__.'/.twig-cs-fixer.cache');

return $config;
