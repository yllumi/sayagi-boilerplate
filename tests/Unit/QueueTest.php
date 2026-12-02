<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\support\Queue;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QueueTest extends TestCase
{
    protected function tearDown(): void
    {
        Queue::fake(null);
    }

    public function testRejectsInvalidQueueNames(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Queue::push('bad queue!', ['message' => 'x']);
    }

    public function testRejectsNegativeDelay(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Queue::push('demo', ['message' => 'x'], -1);
    }

    public function testSendsPayloadThroughTheConfiguredSender(): void
    {
        $sent = [];

        Queue::fake(function (string $queue, array $payload, int $delay) use (&$sent): bool {
            $sent = ['queue' => $queue, 'payload' => $payload, 'delay' => $delay];

            return true;
        });

        self::assertTrue(Queue::push('demo', ['message' => 'Halo'], 30));
        self::assertSame([
            'queue' => 'demo',
            'payload' => ['message' => 'Halo'],
            'delay' => 30,
        ], $sent);
    }

    public function testReturnsFalseWhenTheSenderFails(): void
    {
        Queue::fake(static fn (): bool => throw new RuntimeException('Redis down'));

        self::assertFalse(Queue::push('demo', ['message' => 'Halo']));
    }
}
