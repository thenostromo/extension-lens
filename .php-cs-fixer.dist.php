<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()->in(__DIR__ . '/src')->in(__DIR__ . '/tests')->in(__DIR__ . '/bin');

return (new Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        'single_quote' => true,
        'ordered_imports' => true,
    ])
    ->setFinder($finder);
