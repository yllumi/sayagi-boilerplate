<?php

declare(strict_types=1);

namespace support;

/**
 * Small typed reader for values loaded by vlucas/phpdotenv.
 *
 * Config files are evaluated after the framework loads .env, so this helper
 * can be used directly from config/*.php and config/plugin/**.
 */
final class Env
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return (int) $value;
    }

    public static function string(string $key, string $default = ''): string
    {
        $value = self::get($key);

        return $value === null ? $default : (string) $value;
    }
}
