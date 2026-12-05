<?php

use PhpCsFixer\Config;

return (new Config())
    ->setRules(
        [
            '@PER-CS2.0' => true,
        ],
    )
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in(__DIR__)
            ->name('*.php')
            ->ignoreDotFiles(true)
            ->ignoreVCS(true),
    )
    ->setParallelConfig(
        PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect(),
    );
