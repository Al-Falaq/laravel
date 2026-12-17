<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withPhpSets(php84: true)
    // Forward-compatibility seams keep foreign class names as strings: `::class`
    // makes max-level static analysis depend on a class an older core has not declared.
    ->withSkip([
        StringClassNameToClassConstantRector::class => [
            __DIR__.'/src/Core/CorePrayerTimesResolver.php',
            __DIR__.'/tests/CoreCacheAdapterTest.php',
            __DIR__.'/tests/FacadeAdoptionParityTest.php',
        ],
    ]);
