<?php

declare(strict_types=1);

namespace app\service;

use app\support\AppLog;
use support\Cache;
use Throwable;

/**
 * Fixed-window rate limiter backed by support\Cache.
 *
 * Fails open when the cache is unavailable (availability over strictness),
 * but always logs the failure so monitoring can catch a broken cache.
 */
final class RateLimiter
{
    /**
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public static function check(string $key, int $maxAttempts, int $decaySeconds): array
    {
        $maxAttempts = max(1, $maxAttempts);
        $state = self::read($key);
        $now = time();

        if ($state === null || $state['reset_at'] <= $now) {
            return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
        }

        if ($state['attempts'] >= $maxAttempts) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => max(1, $state['reset_at'] - $now),
            ];
        }

        return [
            'allowed' => true,
            'remaining' => max(0, $maxAttempts - $state['attempts']),
            'retry_after' => 0,
        ];
    }

    public static function hit(string $key, int $decaySeconds): void
    {
        $state = self::read($key);
        $now = time();

        if ($state === null || $state['reset_at'] <= $now) {
            $state = ['attempts' => 0, 'reset_at' => $now + max(1, $decaySeconds)];
        }

        $state['attempts']++;

        try {
            Cache::set(self::cacheKey($key), $state, max(1, $state['reset_at'] - $now));
        } catch (Throwable $exception) {
            AppLog::event('warning', 'rate_limiter.cache_failed', [
                'error_message' => $exception->getMessage(),
            ]);
        }
    }

    public static function clear(string $key): void
    {
        try {
            Cache::delete(self::cacheKey($key));
        } catch (Throwable) {
            // Ignore: clearing a counter is best-effort.
        }
    }

    /**
     * @return array{attempts: int, reset_at: int}|null
     */
    private static function read(string $key): ?array
    {
        try {
            $state = Cache::get(self::cacheKey($key));
        } catch (Throwable $exception) {
            AppLog::event('warning', 'rate_limiter.cache_failed', [
                'error_message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (!is_array($state) || !isset($state['attempts'], $state['reset_at'])) {
            return null;
        }

        return ['attempts' => (int) $state['attempts'], 'reset_at' => (int) $state['reset_at']];
    }

    private static function cacheKey(string $key): string
    {
        return 'sbz_ratelimit_' . sha1($key);
    }
}
