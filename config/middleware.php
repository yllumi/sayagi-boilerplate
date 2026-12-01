<?php

return [
    '' => [
        app\middleware\CorsMiddleware::class,
        app\middleware\AssetNotFoundMiddleware::class,
    ],
];
