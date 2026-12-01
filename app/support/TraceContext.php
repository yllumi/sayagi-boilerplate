<?php

declare(strict_types=1);

namespace app\support;

/**
 * Per-request correlation id shared by logs, API errors, and error pages.
 *
 * Workerman handles one request at a time per process, so a static value is
 * safe here. TraceMiddleware starts a new id for every request, which also
 * clears any value left behind by a failed request.
 */
final class TraceContext
{
    private const PATTERN = '/^[A-Za-z0-9._-]{8,128}$/';

    private static ?string $traceId = null;

    public static function start(?string $incoming = null): string
    {
        self::$traceId = $incoming !== null && preg_match(self::PATTERN, $incoming) === 1
            ? $incoming
            : self::generate();

        return self::$traceId;
    }

    public static function id(): string
    {
        return self::$traceId ??= self::generate();
    }

    public static function peek(): ?string
    {
        return self::$traceId;
    }

    public static function reset(): void
    {
        self::$traceId = null;
    }

    public static function generate(): string
    {
        return 'sbz-' . bin2hex(random_bytes(12));
    }
}
