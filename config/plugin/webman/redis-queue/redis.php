<?php

use support\Env;

$password = Env::string('REDIS_PASSWORD', '');

return [
    'default' => [
        'host' => 'redis://' . Env::string('REDIS_HOST', '127.0.0.1') . ':' . Env::int('REDIS_PORT', 6379),
        'options' => [
            'auth' => $password !== '' ? $password : null,
            'db' => Env::int('REDIS_QUEUE_DB', 2),
            'prefix' => Env::string('REDIS_QUEUE_PREFIX', 'sbz-queue-'),
            'max_attempts' => Env::int('REDIS_QUEUE_MAX_ATTEMPTS', 5),
            'retry_seconds' => Env::int('REDIS_QUEUE_RETRY_SECONDS', 5),
        ],
        'pool' => [
            'max_connections' => Env::int('REDIS_QUEUE_POOL_MAX', 5),
            'min_connections' => Env::int('REDIS_QUEUE_POOL_MIN', 1),
            'wait_timeout' => 3,
            'idle_timeout' => 60,
            'heartbeat_interval' => 50,
        ],
    ],
];
