<?php

return [
    '' => [
        // Trace first: every response and log line carries the same trace_id.
        app\middleware\TraceMiddleware::class,
        app\middleware\CorsMiddleware::class,
        app\middleware\MaintenanceMiddleware::class,
        app\middleware\AssetNotFoundMiddleware::class,
    ],
];
