<?php

use app\support\Log\TraceProcessor;
use Monolog\Formatter\JsonFormatter;
use Monolog\Logger;

return [
    'default' => [
        'handlers' => [
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/logs/redis-queue/queue.log',
                    \support\Env::int('LOG_MAX_FILES', 14),
                    Logger::DEBUG,
                ],
                'formatter' => [
                    'class' => JsonFormatter::class,
                    'constructor' => [JsonFormatter::BATCH_MODE_JSON, true, true, false],
                ],
            ],
        ],
        'processors' => [
            ['class' => TraceProcessor::class],
        ],
    ],
];
