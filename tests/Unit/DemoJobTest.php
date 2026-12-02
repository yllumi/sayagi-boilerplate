<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\queue\redis\DemoJob;
use PHPUnit\Framework\TestCase;

final class DemoJobTest extends TestCase
{
    public function testExposesTheDemoQueueAndConnection(): void
    {
        $job = new DemoJob();

        self::assertSame('demo', $job->queue);
        self::assertSame('default', $job->connection);
    }

    public function testHandleNormalizesTheMessage(): void
    {
        $job = new DemoJob();

        $result = $job->handle(['message' => '  Halo queue  ']);

        self::assertSame('Halo queue', $result['message']);
        self::assertArrayHasKey('received_at', $result);
    }

    public function testHandleFallsBackForEmptyMessages(): void
    {
        $job = new DemoJob();

        self::assertSame('(kosong)', $job->handle([])['message']);
        self::assertSame('(kosong)', $job->handle(['message' => '   '])['message']);
    }
}
