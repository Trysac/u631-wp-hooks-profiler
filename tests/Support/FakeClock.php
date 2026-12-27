<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests\Support;

use Trysac\WpHooksProfiler\Clock;

/**
 * Manually advanced clock.
 *
 * @internal
 */
final class FakeClock implements Clock
{
    private float $now = 0.0;
    private int $memory = 0;

    public function advance(float $ms): void
    {
        $this->now += $ms;
    }

    public function allocate(int $bytes): void
    {
        $this->memory += $bytes;
    }

    public function nowMs(): float
    {
        return $this->now;
    }

    public function memoryBytes(): int
    {
        return $this->memory;
    }
}
