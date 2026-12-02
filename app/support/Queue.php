<?php

declare(strict_types=1);

namespace app\support;

use InvalidArgumentException;
use Throwable;
use Webman\RedisQueue\Client;
use Webman\RedisQueue\Redis;

/**
 * Small producer facade for webman/redis-queue.
 *
 * push() uses the synchronous Redis client so the caller gets a real success
 * result and messages are not lost if the worker restarts. pushAsync() is
 * available for high-throughput, non-critical jobs.
 */
final class Queue
{
    public const DEMO = 'demo';

    /** @var callable(string, array, int): bool|null */
    private static $sender = null;

    public static function push(string $queue, array $payload, int $delay = 0): bool
    {
        $queue = self::validate($queue, $delay);

        try {
            $sender = self::$sender
                ?? static fn (string $name, array $data, int $seconds): bool => Redis::connection()->send($name, $data, $seconds);

            $result = (bool) $sender($queue, $payload, $delay);

            AppLog::event('info', 'queue.pushed', [
                'queue' => $queue,
                'delay' => $delay,
                'success' => $result,
            ]);

            return $result;
        } catch (Throwable $exception) {
            AppLog::event('error', 'queue.push_failed', [
                'queue' => $queue,
                'delay' => $delay,
                'error_message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Async delivery is fire-and-forget: it can only be used inside the
     * Workerman runtime and may lose messages if the process restarts.
     */
    public static function pushAsync(string $queue, array $payload, int $delay = 0): bool
    {
        $queue = self::validate($queue, $delay);

        try {
            Client::connection()->send($queue, $payload, $delay);

            AppLog::event('info', 'queue.pushed_async', [
                'queue' => $queue,
                'delay' => $delay,
            ]);

            return true;
        } catch (Throwable $exception) {
            AppLog::event('error', 'queue.push_failed', [
                'queue' => $queue,
                'delay' => $delay,
                'error_message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Test seam: replace the synchronous sender. Pass null to restore Redis.
     *
     * @param callable(string, array, int): bool|null $sender
     */
    public static function fake(?callable $sender): void
    {
        self::$sender = $sender;
    }

    private static function validate(string $queue, int $delay): string
    {
        $queue = trim($queue);

        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $queue) !== 1) {
            throw new InvalidArgumentException('Nama queue tidak valid (maks 64 karakter: huruf, angka, titik, garis bawah, tanda hubung).');
        }

        if ($delay < 0) {
            throw new InvalidArgumentException('Delay queue tidak boleh negatif.');
        }

        return $queue;
    }
}
