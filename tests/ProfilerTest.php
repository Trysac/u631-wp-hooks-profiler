<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Trysac\WpHooksProfiler\CallbackStat;
use Trysac\WpHooksProfiler\Profiler;
use Trysac\WpHooksProfiler\ProfilerException;
use Trysac\WpHooksProfiler\Report;
use Trysac\WpHooksProfiler\Tests\Support\FakeClock;
use Trysac\WpHooksProfiler\Tests\Support\FakeHook;
use Trysac\WpHooksProfiler\Tests\Support\Handler;

/**
 * @internal
 */
final class ProfilerTest extends TestCase
{
    private FakeClock $clock;

    protected function setUp(): void
    {
        $this->clock = new FakeClock();
    }

    public function testReportIsOrderedBySelfTime(): void
    {
        $clock = $this->clock;
        $hook = new FakeHook();
        $hook->add(static function () use ($clock): void {
            $clock->advance(10.0);
        });
        $hook->add(static function () use ($clock): void {
            $clock->advance(30.0);
        });
        $profiler = new Profiler(['init' => $hook], $clock);
        $profiler->start();
        $hook->apply('x');
        $report = $profiler->stop();
        $stats = $report->stats();
        self::assertCount(2, $stats);
        self::assertSame([30.0, 10.0], array_map(static fn(CallbackStat $s): float => $s->selfMs, $stats));
        self::assertSame(40.0, $report->totalMs());
        self::assertSame('init', $this->first($report)->hook);
    }

    #[TestDox('nested hooks are not counted twice')]
    public function testNestedHooksAreNotCountedTwice(): void
    {
        $clock = $this->clock;
        $inner = new FakeHook();
        $outer = new FakeHook();
        $inner->add(static function () use ($clock): void {
            $clock->advance(20.0);
        });
        $outer->add(static function () use ($clock, $inner): void {
            $clock->advance(15.0);
            $inner->apply('x');
            $clock->advance(15.0);
        });
        $profiler = new Profiler(['outer' => $outer, 'inner' => $inner], $clock);
        $profiler->start();
        $outer->apply('x');
        $report = $profiler->stop();
        $o = $this->byHook($report, 'outer');
        $i = $this->byHook($report, 'inner');
        self::assertSame(30.0, $o->selfMs);
        self::assertSame(50.0, $o->totalMs);
        self::assertSame(20.0, $i->selfMs);
        self::assertSame(50.0, $report->totalMs());
    }

    #[TestDox('a profiled filter keeps its value')]
    public function testAProfiledFilterKeepsItsValue(): void
    {
        $seen = [];
        $hook = new FakeHook();
        $hook->add(static function (string $first, string ...$rest) use (&$seen): string {
            $seen[] = 1 + count($rest);

            return $first . 'b';
        }, 10, 2);
        self::assertSame('ab', $hook->apply('a', 'extra'));
        $profiler = new Profiler(['f' => $hook], $this->clock);
        $profiler->start();
        self::assertSame('ab', $hook->apply('a', 'extra'));
        $profiler->stop();
        self::assertSame([2, 2], $seen);
    }

    public function testACallbackThatThrowsIsMeasuredAndRethrown(): void
    {
        $clock = $this->clock;
        $boom = new \RuntimeException('boom');
        $hook = new FakeHook();
        $hook->add(static function () use ($clock, $boom): never {
            $clock->advance(5.0);

            throw $boom;
        });
        $profiler = new Profiler(['init' => $hook], $clock);
        $profiler->start();
        try {
            $hook->apply('x');
            self::fail('the exception must propagate');
        } catch (\RuntimeException $caught) {
            self::assertSame($boom, $caught);
        }
        $report = $profiler->stop();
        self::assertSame(5.0, $this->first($report)->selfMs);
        self::assertSame(1, $this->first($report)->calls);
    }

    #[TestDox('priority and order stay the same')]
    public function testPriorityAndOrderStayTheSame(): void
    {
        $order = [];
        $hook = new FakeHook();
        $hook->add(static function (string $v) use (&$order): string {
            $order[] = 'b';

            return $v;
        }, 10);
        $hook->add(static function (string $v) use (&$order): string {
            $order[] = 'a';

            return $v;
        }, 5);
        $hook->add(static function (string $v) use (&$order): string {
            $order[] = 'c';

            return $v;
        }, 10);
        $hook->apply('x');
        $without = $order;
        /** @var list<string> $order */
        $order = [];
        $profiler = new Profiler(['init' => $hook], $this->clock);
        $profiler->start();
        $hook->apply('x');
        $profiler->stop();
        self::assertSame(['a', 'b', 'c'], $without);
        self::assertSame($without, $order);
    }

    #[TestDox('stop restores the original hook table')]
    public function testStopRestoresTheOriginalHookTable(): void
    {
        $hook = new FakeHook();
        $hook->add(static fn(string $v): string => $v . '1', 10);
        $hook->add(static fn(string $v): string => $v . '2', 5);
        $before = $hook->callbacks;
        $snapshot = clone $hook;
        $profiler = new Profiler(['init' => $hook], $this->clock);
        $profiler->start();
        self::assertNotSame($before, $hook->callbacks);
        self::assertSame(10, array_key_first(array_slice($hook->callbacks, 1, 1, true)));
        $profiler->stop();
        self::assertSame($before, $hook->callbacks);
        self::assertSame(array_keys($snapshot->callbacks), array_keys($hook->callbacks));
    }

    public function testStopKeepsCallbacksAddedAfterStart(): void
    {
        $hook = new FakeHook();
        $hook->add(static fn(string $v): string => $v . '1');
        $profiler = new Profiler(['init' => $hook], $this->clock);
        $profiler->start();
        $hook->add(static fn(string $v): string => $v . '2');
        $profiler->stop();
        self::assertSame(['cb0', 'cb1'], array_keys($hook->callbacks[10] ?? []));
        self::assertSame('x12', $hook->apply('x'));
    }

    public function testRecursiveHooksAreMeasured(): void
    {
        $clock = $this->clock;
        $hook = new FakeHook();
        $depth = 0;
        $hook->add(static function () use ($clock, $hook, &$depth): void {
            $clock->advance(10.0);
            if (0 === $depth++) {
                $hook->apply('x');
            }
            $clock->advance(10.0);
        });
        $profiler = new Profiler(['r' => $hook], $clock);
        $profiler->start();
        $hook->apply('x');
        $report = $profiler->stop();
        self::assertSame(2, $this->first($report)->calls);
        self::assertSame(40.0, $this->first($report)->selfMs);
        self::assertSame(40.0, $report->totalMs());
    }

    public function testMemoryAndCallCounts(): void
    {
        $clock = $this->clock;
        $hook = new FakeHook();
        $hook->add(static function () use ($clock): void {
            $clock->allocate(1024);
        });
        $profiler = new Profiler(['init' => $hook], $clock);
        $profiler->start();
        $hook->apply('x');
        $hook->apply('x');
        $stat = $this->first($profiler->report());
        $profiler->stop();
        self::assertSame(2048, $stat->memoryBytes);
        self::assertSame(2, $stat->calls);
    }

    public function testSourcesAreAssignedFromFiles(): void
    {
        $plugin = require __DIR__ . '/fixtures/wp-content/plugins/shop/shop.php';
        $theme = require __DIR__ . '/fixtures/wp-content/themes/base/functions.php';
        self::assertInstanceOf(\Closure::class, $plugin);
        self::assertInstanceOf(\Closure::class, $theme);
        $hook = new FakeHook();
        $hook->add('strtoupper');
        $hook->add([new Handler(), 'run']);
        $hook->add($plugin);
        $hook->add($theme);
        $profiler = new Profiler(['init' => $hook], $this->clock);
        $profiler->start();
        $hook->apply('x');
        $stats = $profiler->stop()->stats();
        $sources = [];
        foreach ($stats as $stat) {
            $sources[$stat->callback] = $stat->source;
        }
        self::assertSame('plugin: shop', $sources['closure at shop.php:5'] ?? null);
        self::assertSame('theme: base', $sources['closure at functions.php:5'] ?? null);
        self::assertSame('core', $sources['strtoupper'] ?? null);
        self::assertSame('core', $sources[Handler::class . '::run'] ?? null);
    }

    public function testLifecycleErrors(): void
    {
        $profiler = new Profiler([], $this->clock);
        $this->assertCode('not_started', static fn() => $profiler->stop());
        $profiler->start();
        $this->assertCode('already_started', static fn() => $profiler->start());
        $profiler->stop();
        $this->assertCode('invalid_limit', fn() => new Profiler([], $this->clock, 0));
    }

    public function testMalformedHooksAreRejectedWithoutChangingTheTable(): void
    {
        $this->assertCode('invalid_hook', fn() => new Profiler(['a' => new \stdClass()], $this->clock)->start());
        $this->assertCode('invalid_hook', fn() => new Profiler(['a' => $this->raw('x')], $this->clock)->start());
        $this->assertCode('invalid_hook', fn() => new Profiler(['a' => $this->raw([10 => 'x'])], $this->clock)->start());
        $this->assertCode('invalid_hook', fn() => new Profiler(['a' => $this->raw([10 => ['i' => 'x']])], $this->clock)->start());
        $this->assertCode('invalid_callback', fn() => new Profiler(['a' => $this->raw([10 => ['i' => ['accepted_args' => 1]]])], $this->clock)->start());
        $this->assertCode('invalid_callback', fn() => new Profiler(['a' => $this->raw([10 => ['i' => ['function' => 'no_such_fn_zz', 'accepted_args' => 1]]])], $this->clock)->start());

        $hook = new FakeHook();
        $hook->add('strtoupper');
        $hook->add('strtolower');
        $before = $hook->callbacks;
        $this->assertCode('too_many_callbacks', fn() => new Profiler(['a' => $hook], $this->clock, 1)->start());
        self::assertSame($before, $hook->callbacks);
    }

    public function testOverheadOf10000Calls(): void
    {
        $hook = new FakeHook();
        $hook->add(static fn(string $v): string => $v);
        $start = hrtime(true);
        for ($i = 0; $i < 10000; ++$i) {
            $hook->apply('x');
        }
        $base = hrtime(true) - $start;
        $profiler = new Profiler(['t' => $hook]);
        $profiler->start();
        $start = hrtime(true);
        for ($i = 0; $i < 10000; ++$i) {
            $hook->apply('x');
        }
        $profiled = hrtime(true) - $start;
        $report = $profiler->stop();
        $perCallMicroseconds = ($profiled - $base) / 10000 / 1000;
        self::assertSame(10000, $this->first($report)->calls);
        self::assertLessThan(1000.0, $perCallMicroseconds);
    }

    private function byHook(Report $report, string $hook): CallbackStat
    {
        foreach ($report->stats() as $stat) {
            if ($stat->hook === $hook) {
                return $stat;
            }
        }
        self::fail('hook not found');
    }

    private function raw(mixed $callbacks): object
    {
        return new class ($callbacks) {
            public function __construct(public mixed $callbacks) {}
        };
    }

    private function first(Report $report): CallbackStat
    {
        foreach ($report->stats() as $stat) {
            return $stat;
        }
        self::fail('empty report');
    }

    /**
     * @param callable(): mixed $action
     */
    private function assertCode(string $code, callable $action): void
    {
        try {
            $action();
            self::fail('expected ProfilerException ' . $code);
        } catch (ProfilerException $e) {
            self::assertSame($code, $e->errorCode);
        }
    }
}
