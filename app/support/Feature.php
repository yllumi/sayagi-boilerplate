<?php

declare(strict_types=1);

namespace app\support;

/**
 * Reads feature flags from config/features.php.
 *
 * Flags are plain environment switches for now; keep the same interface if a
 * database-backed flag store is added later.
 */
final class Feature
{
    public static function enabled(string $feature): bool
    {
        $flags = self::all();

        return (bool) ($flags[$feature] ?? false);
    }

    /**
     * @return array<string,bool>
     */
    public static function all(): array
    {
        if (!function_exists('config')) {
            return [];
        }

        $flags = (array) config('features', []);
        $result = [];

        foreach ($flags as $name => $enabled) {
            $result[(string) $name] = (bool) $enabled;
        }

        return $result;
    }
}
