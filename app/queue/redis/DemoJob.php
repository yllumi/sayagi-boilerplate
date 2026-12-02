<?php

declare(strict_types=1);

namespace app\queue\redis;

use app\support\AppLog;
use app\support\TraceContext;
use Throwable;
use Webman\RedisQueue\Consumer;

/**
 * Example consumer for the `demo` queue.
 *
 * Create a new consumer with:
 *   php webman redis-queue:consumer my-job
 * then set $queue/$connection and implement consume().
 */
final class DemoJob implements Consumer
{
    public string $queue = 'demo';

    public string $connection = 'default';

    public function consume($data): void
    {
        TraceContext::start();

        if (!is_array($data)) {
            AppLog::event('warning', 'queue.demo.invalid_payload', [
                'queue' => $this->queue,
                'payload_type' => get_debug_type($data),
            ]);

            return;
        }

        try {
            $result = $this->handle($data);

            AppLog::event('info', 'queue.demo.consumed', [
                'queue' => $this->queue,
            ] + $result);
        } catch (Throwable $exception) {
            AppLog::exception($exception, ['queue' => $this->queue]);

            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $data
     * @return array{message: string, received_at: string}
     */
    public function handle(array $data): array
    {
        $message = trim((string) ($data['message'] ?? ''));

        return [
            'message' => $message !== '' ? $message : '(kosong)',
            'received_at' => date(DATE_ATOM),
        ];
    }

    /**
     * Called after every failed attempt; the package retries up to
     * max_attempts before moving the message to the failed queue.
     *
     * @param array<string,mixed> $package
     */
    public function onConsumeFailure(Throwable $exception, $package): void
    {
        AppLog::event('error', 'queue.demo.failed', [
            'queue' => $this->queue,
            'attempts' => is_array($package) ? ($package['attempts'] ?? null) : null,
            'error_message' => $exception->getMessage(),
        ]);
    }
}
