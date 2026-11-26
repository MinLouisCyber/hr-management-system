<?php

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'control_structure_braces' => true,
        'no_multiple_statements_per_line' => true,
        'statement_indentation' => true,
        'class_attributes_separation' => [
            'elements' => ['method' => 'one'],
        ],
    ])
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in(__DIR__ . '/app')
            ->in(__DIR__ . '/public')
            ->name('*.php')
    );
