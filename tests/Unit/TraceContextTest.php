<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\support\TraceContext;
use PHPUnit\Framework\TestCase;

final class TraceContextTest extends TestCase
{
    protected function tearDown(): void
    {
        TraceContext::reset();
    }

    public function testReusesAValidIncomingTraceId(): void
    {
        $incoming = 'abc.123_valid-trace';

        self::assertSame($incoming, TraceContext::start($incoming));
        self::assertSame($incoming, TraceContext::id());
    }

    public function testRejectsShortOrIllegalIncomingValues(): void
    {
        self::assertNotSame('short', TraceContext::start('short'));
        self::assertNotSame('bad value with spaces', TraceContext::start('bad value with spaces'));
    }

    public function testGeneratesAReadableIdAndResets(): void
    {
        $id = TraceContext::start();

        self::assertMatchesRegularExpression('/^sbz-[a-f0-9]{24}$/', $id);
        self::assertSame($id, TraceContext::id());

        TraceContext::reset();

        self::assertNull(TraceContext::peek());
        self::assertNotSame($id, TraceContext::id());
    }
}
