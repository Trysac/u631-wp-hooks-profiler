<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpHooksProfiler\CallbackStat;
use Trysac\WpHooksProfiler\Report;

/**
 * @internal
 */
final class ReportTest extends TestCase
{
    public function testOrdersBySelfTimeThenNames(): void
    {
        $report = new Report([
            new CallbackStat('init', 'b', 'core', 1, 10.0, 10.0),
            new CallbackStat('init', 'a', 'core', 1, 30.0, 30.0),
            new CallbackStat('init', 'a', 'core', 1, 10.0, 10.0),
            new CallbackStat('abc', 'z', 'core', 1, 10.0, 10.0),
        ]);
        $order = array_map(static fn(CallbackStat $s): string => $s->hook . ':' . $s->callback, $report->stats());
        self::assertSame(['init:a', 'abc:z', 'init:a', 'init:b'], $order);
        self::assertSame(60.0, $report->totalMs());
    }

    public function testJsonHasTheDocumentedKeysAndIsDeterministic(): void
    {
        $make = static fn(): Report => new Report([
            new CallbackStat('init', 'My\Class::method', 'plugin: shop', 2, 1.23456, 2.5),
            new CallbackStat('init', 'my_function', 'core', 1, 0.5, 0.5),
        ]);
        self::assertSame($make()->toJson(), $make()->toJson());
        $decoded = json_decode($make()->toJson(), true, 512, JSON_THROW_ON_ERROR);
        /** @var list<array<string, mixed>> $decoded */
        self::assertIsArray($decoded);
        self::assertArrayHasKey(0, $decoded);
        self::assertSame(['hook', 'callback', 'source', 'calls', 'self_ms', 'total_ms'], array_keys($decoded[0]));
        self::assertSame(1.235, $decoded[0]['self_ms'] ?? null);
        self::assertSame('My\Class::method', $decoded[0]['callback'] ?? null);
    }

    public function testEmptyReport(): void
    {
        $report = new Report([]);
        self::assertSame('[]', $report->toJson());
        self::assertSame(0.0, $report->totalMs());
        self::assertSame([], $report->toArray());
    }
}
