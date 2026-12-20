<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    // Names stay unimported: php-cs-fixer @Symfony undoes the import and the two loop forever.
    ->withImportNames(importNames: false, importDocBlockNames: false, removeUnusedImports: true)
    ->withPhpSets()
    ->withComposerBased(doctrine: true, phpunit: true, symfony: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        privatization: true,
    );
