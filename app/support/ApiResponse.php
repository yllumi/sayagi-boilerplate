<?php

namespace app\support;

use support\Response;

/**
 * Single envelope for every JSON response.
 *
 * Errors must use fail() with an ErrorCode so the code, HTTP status, log
 * entry, and documentation stay in sync.
 */
final class ApiResponse
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE;

    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        array $meta = [],
        array $headers = [],
    ): Response {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return self::json($payload, $status, $headers);
    }

    /**
     * @param mixed $errors Field errors (array<string,list<string>>) or extra structured detail.
     * @param array<string,string|int> $headers Extra response headers (e.g. Retry-After).
     */
    public static function fail(
        ErrorCode $code,
        ?string $message = null,
        mixed $errors = null,
        array $meta = [],
        ?int $status = null,
        array $headers = [],
    ): Response {
        $traceId = TraceContext::id();

        $payload = [
            'success' => false,
            'code' => $code->value,
            'message' => $message ?? $code->message(),
            'trace_id' => $traceId,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        $retryAfter = $code->retryAfter();

        if ($retryAfter !== null && !isset($headers['Retry-After'])) {
            $headers['Retry-After'] = (string) $retryAfter;
        }

        $headers['X-Request-Id'] = $traceId;

        AppLog::errorCode($code, self::requestContext());

        return self::json($payload, $status ?? $code->httpStatus(), $headers);
    }

    /**
     * @return array<string,mixed>
     */
    private static function requestContext(): array
    {
        if (!function_exists('request')) {
            return [];
        }

        try {
            $request = request();

            return [
                'method' => $request->method(),
                'path' => '/' . trim((string) $request->path(), '/'),
                'ip' => $request->getRealIp(),
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    private static function json(array $payload, int $status, array $headers = []): Response
    {
        $body = json_encode($payload, self::JSON_FLAGS);

        return new Response(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'] + $headers,
            $body === false
                ? '{"success":false,"code":"SBZ-SYS-001","message":"Terjadi kesalahan pada server."}'
                : $body,
        );
    }
}
