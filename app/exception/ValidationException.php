<?php

declare(strict_types=1);

namespace app\exception;

use app\support\ApiResponse;
use app\support\ErrorCode;
use support\validation\ValidationException as BaseValidationException;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * Maps webman/validation failures to the project error envelope.
 *
 * The package only attaches the first error message to the exception, so
 * attribute validation returns one message. Use manual validation with
 * `fails()` / `errors()->toArray()` when the client needs per-field errors.
 */
final class ValidationException extends BaseValidationException
{
    public function render(Request $request): ?Response
    {
        $path = trim($request->path(), '/');

        if ($path === 'api' || str_starts_with($path, 'api/')) {
            return ApiResponse::fail(ErrorCode::ValidationFailed, $this->getMessage());
        }

        return null;
    }
}
