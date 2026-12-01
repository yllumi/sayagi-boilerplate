<?php

/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use app\support\Log\TraceProcessor;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Logger;
use support\Env;

/**
 * Structured JSON logs by default.
 *
 * Every record (framework + application) gets trace_id/app/env/version from
 * TraceProcessor, so `jq 'select(.extra.trace_id=="...")'` finds the whole
 * request. Set LOG_JSON=false for human-readable lines while debugging.
 */
$json = Env::bool('LOG_JSON', true);

try {
    $level = Logger::toMonologLevel(Env::string('LOG_LEVEL', 'debug'));
} catch (\Throwable) {
    // A typo in LOG_LEVEL must not take the application down.
    $level = Logger::DEBUG;
}

return [
    'default' => [
        'handlers' => [
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/logs/webman.log',
                    Env::int('LOG_MAX_FILES', 14),
                    $level,
                ],
                'formatter' => $json
                    ? [
                        'class' => JsonFormatter::class,
                        'constructor' => [JsonFormatter::BATCH_MODE_JSON, true, true, false],
                    ]
                    : [
                        'class' => LineFormatter::class,
                        'constructor' => [null, 'Y-m-d H:i:s', true, true],
                    ],
            ],
        ],
        'processors' => [
            ['class' => TraceProcessor::class],
        ],
    ],
];
