<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Clock backed by the monotonic system timer and the PHP memory counter.
 */
final class SystemClock implements Clock
{
    /**
     * Returns the monotonic timer in milliseconds.
     */
    public function nowMs(): float
    {
        return hrtime(true) / 1_000_000;
    }

    /**
     * Returns the memory currently used by PHP, in bytes.
     */
    public function memoryBytes(): int
    {
        return memory_get_usage();
    }
}
