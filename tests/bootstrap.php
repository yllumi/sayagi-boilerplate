<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$envFile = dirname(__DIR__) . '/.env';

if (class_exists(\Dotenv\Dotenv::class) && is_file($envFile)) {
    \Dotenv\Dotenv::createUnsafeMutable(dirname(__DIR__))->load();
}
