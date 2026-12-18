<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Symfony\Set\SymfonySetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSymfonyContainerXml(__DIR__ . '/var/cache/dev/App_KernelDevDebugContainer.xml')
    ->withSets([
        SymfonySetList::SYMFONY_63,
        SymfonySetList::SYMFONY_64,
    ])
    // Renamed classes would otherwise be written as inline FQCNs next to the stale `use` statement.
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
;
