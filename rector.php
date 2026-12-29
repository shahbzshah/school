<?php

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap/app.php',
        __DIR__.'/database',
        __DIR__.'/public',
        __DIR__.'/Modules',
    ])
    ->withSkip([
        __DIR__.'/Modules/*/Resources/*',
        __DIR__.'/Modules/*/vendor/*',
        __DIR__.'/Modules/*/Config/*',
        __DIR__.'/Modules/*/Routes/*',
    ])

    ->withParallel(300, 16, 16)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
        strictBooleans: true,
    )
    ->withPhpSets();
