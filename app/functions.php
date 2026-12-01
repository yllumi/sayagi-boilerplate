<?php

/**
 * Project helpers.
 *
 * Keep this file small: business logic belongs in app/service or app/support.
 */

use app\support\ErrorCode;
use app\support\TraceContext;

if (!function_exists('trace_id')) {
    /**
     * Correlation id for the current request (also shown on error pages).
     */
    function trace_id(): ?string
    {
        return class_exists(TraceContext::class) ? TraceContext::peek() : null;
    }
}

if (!function_exists('error_code')) {
    function error_code(string $code): ?ErrorCode
    {
        return ErrorCode::tryFromCode($code);
    }
}
