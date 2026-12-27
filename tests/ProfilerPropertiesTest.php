<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpHooksProfiler\Profiler;
use Trysac\WpHooksProfiler\Tests\Support\FakeClock;
use Trysac\WpHooksProfiler\Tests\Support\FakeHook;

/**
 * Property test against an obviously correct model: the sum and the order of random durations.
 *
 * @internal
 */
final class ProfilerPropertiesTest extends TestCase
{
    public function testTotalAndOrderMatchTheModel(): void
    {
        mt_srand(1234);
        for ($round = 0; $round < 20; ++$round) {
            $clock = new FakeClock();
            $hooks = [];
            $durations = [];
            $count = mt_rand(1, 8);
            for ($i = 0; $i < $count; ++$i) {
                $ms = (float) mt_rand(0, 100);
                $durations['h' . $i] = $ms;
                $hook = new FakeHook();
                $hook->add(static function () use ($clock, $ms): void {
                    $clock->advance($ms);
                });
                $hooks['h' . $i] = $hook;
            }
            $profiler = new Profiler($hooks, $clock);
            $profiler->start();
            foreach ($hooks as $hook) {
                $hook->apply('x');
            }
            $report = $profiler->stop();
            self::assertSame(array_sum($durations), $report->totalMs());
            self::assertCount($count, $report->stats());
            $selfs = array_map(static fn($s): float => $s->selfMs, $report->stats());
            $sorted = $selfs;
            rsort($sorted);
            self::assertSame($sorted, $selfs);
        }
    }
}
