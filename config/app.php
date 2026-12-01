<?php

use support\Env;
use support\Request;

return [
    'debug' => Env::bool('APP_DEBUG', false),
    'error_reporting' => E_ALL,
    'default_timezone' => 'Asia/Jakarta',
    'request_class' => Request::class,
    'public_path' => base_path() . DIRECTORY_SEPARATOR . 'public',
    'runtime_path' => base_path(false) . DIRECTORY_SEPARATOR . 'runtime',
    'controller_suffix' => 'Controller',
    'controller_reuse' => false,
    'name' => Env::string('APP_NAME', 'Sayagi Svelte'),
    'url' => Env::string('APP_URL', 'http://localhost:8989'),
    'env' => Env::string('APP_ENV', 'production'),
    'version' => '0.1.0',
];
