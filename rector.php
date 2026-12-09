<?php

use Rector\Config\RectorConfig;

/** Conserva la compatibilidad PHP declarada en Composer; la revisión usa dry-run. */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
    ])
    ->withPhpSets();
