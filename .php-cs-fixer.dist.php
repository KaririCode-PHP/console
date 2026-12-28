<?php

declare(strict_types=1);

// Specification 4.11.0 §29.1 "composer cs-check": PER Coding Style clean.
return (new PhpCsFixer\Config())
    ->setRules(['@PER-CS3x0' => true])
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in([__DIR__ . '/src', __DIR__ . '/tests'])
            ->append([__FILE__]),
    );
