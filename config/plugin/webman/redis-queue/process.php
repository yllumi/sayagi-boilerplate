<?php

use support\Env;

return [
    'redis_consumer' => [
        'handler' => Webman\RedisQueue\Process\Consumer::class,
        'count' => Env::int('REDIS_QUEUE_CONSUMER_COUNT', 2),
        'constructor' => [
            'consumer_dir' => app_path() . '/queue/redis',
        ],
    ],
];
