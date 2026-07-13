<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return (new Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@auto' => true,
        '@PhpCsFixer' => true,
        '@Symfony' => true,
    ])
    ->setFinder(
        (new Finder())
            ->in('src')
            ->in('tests')
    )
;
