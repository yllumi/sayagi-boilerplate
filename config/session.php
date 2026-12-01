<?php

use support\Env;
use Webman\Session\FileSessionHandler;
use Webman\Session\RedisClusterSessionHandler;
use Webman\Session\RedisSessionHandler;

$driver = Env::string('SESSION_DRIVER', 'file');

$handlers = [
    'file' => FileSessionHandler::class,
    'redis' => RedisSessionHandler::class,
    'redis_cluster' => RedisClusterSessionHandler::class,
];

return [
    'type' => $driver,
    'handler' => $handlers[$driver] ?? FileSessionHandler::class,
    'config' => [
        'file' => [
            'save_path' => runtime_path() . '/sessions',
        ],
        'redis' => [
            'host' => Env::string('REDIS_HOST', '127.0.0.1'),
            'port' => Env::int('REDIS_PORT', 6379),
            'auth' => Env::string('REDIS_PASSWORD', ''),
            'timeout' => 2,
            'database' => Env::string('REDIS_DB', '0'),
            'prefix' => 'redis_session_',
        ],
        'redis_cluster' => [
            'host' => ['127.0.0.1:7000', '127.0.0.1:7001', '127.0.0.1:7002'],
            'timeout' => 2,
            'auth' => Env::string('REDIS_PASSWORD', ''),
            'prefix' => 'redis_session_',
        ],
    ],
    'session_name' => Env::string('SESSION_NAME', 'sayagi_svelte_session'),
    'auto_update_timestamp' => false,
    'lifetime' => 7 * 24 * 60 * 60,
    'cookie_lifetime' => 365 * 24 * 60 * 60,
    'cookie_path' => '/',
    'domain' => Env::string('SESSION_DOMAIN', ''),
    'http_only' => true,
    'secure' => Env::bool('SESSION_SECURE', false),
    'same_site' => 'lax',
    'gc_probability' => [1, 1000],
];
