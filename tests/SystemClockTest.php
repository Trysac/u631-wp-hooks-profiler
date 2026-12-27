<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpHooksProfiler\ProfilerException;
use Trysac\WpHooksProfiler\SystemClock;

/**
 * @internal
 */
final class SystemClockTest extends TestCase
{
    public function testReadings(): void
    {
        $clock = new SystemClock();
        $a = $clock->nowMs();
        $b = $clock->nowMs();
        self::assertGreaterThanOrEqual($a, $b);
        self::assertGreaterThan(0, $clock->memoryBytes());
    }

    public function testExceptionKeepsCodeAndCapsMessage(): void
    {
        $cause = new \RuntimeException('cause');
        $error = new ProfilerException('some_code', str_repeat('x', 500), $cause);
        self::assertSame('some_code', $error->errorCode);
        self::assertSame(200, strlen($error->getMessage()));
        self::assertSame($cause, $error->getPrevious());
    }
}
