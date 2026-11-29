<?php

$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__ . '/model', __DIR__ . '/controller', __DIR__ . '/config'])
    ->exclude(['vendor', 'node_modules', 'tools/phpqrcode']);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'no_trailing_whitespace' => true,
    ])
    ->setFinder($finder);
