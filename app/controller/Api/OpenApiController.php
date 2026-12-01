<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\ErrorCode;
use app\support\Feature;
use support\Response;

/**
 * Serves the committed OpenAPI contract so clients and tests can discover it.
 */
final class OpenApiController
{
    public function show()
    {
        if (!Feature::enabled('api_docs')) {
            return ApiResponse::fail(ErrorCode::ApiEndpointNotFound);
        }

        $file = base_path('docs/openapi.json');

        if (!is_file($file)) {
            return ApiResponse::fail(ErrorCode::ApiEndpointNotFound);
        }

        return new Response(
            200,
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
            (string) file_get_contents($file),
        );
    }
}
