<?php

use support\Env;

return [
    'default' => [
        'host' => Env::string('REDIS_HOST', '127.0.0.1'),
        'password' => Env::get('REDIS_PASSWORD') ?: null,
        'port' => Env::int('REDIS_PORT', 6379),
        'database' => Env::int('REDIS_DB', 0),
        'timeout' => 2,
    ],
    'cache' => [
        'host' => Env::string('REDIS_HOST', '127.0.0.1'),
        'password' => Env::get('REDIS_PASSWORD') ?: null,
        'port' => Env::int('REDIS_PORT', 6379),
        'database' => Env::int('REDIS_CACHE_DB', 1),
        'timeout' => 2,
    ],
];
