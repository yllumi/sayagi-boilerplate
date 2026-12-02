<?php

return [
    '' => [
        // Trace first: every response and log line carries the same trace_id.
        app\middleware\TraceMiddleware::class,
        app\middleware\CorsMiddleware::class,
        app\middleware\MaintenanceMiddleware::class,
        app\middleware\ApiNotFoundMiddleware::class,
        app\middleware\AssetNotFoundMiddleware::class,
        // Keep last: attribute validation must run after trace/cors/maintenance.
        Webman\Validation\Middleware::class,
    ],
];
