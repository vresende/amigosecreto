<?php

declare(strict_types=1);

/*
 * Only the keys that differ from the package defaults. This file is merged over
 * vendor/tallstackui/tallstackui/src/config.php by the package itself.
 */
return [
    'prefix' => 'ts-',

    'components' => [
        'toast' => [1 => ['position' => 'top-center', 'timeout' => 4]],
        'slide' => [1 => ['size' => 'md', 'blur' => 'sm']],
    ],
];
