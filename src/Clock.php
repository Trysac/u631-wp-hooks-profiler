<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Source of time and memory readings, injected so tests are deterministic.
 */
interface Clock
{
    /**
     * Returns a monotonic reading in milliseconds.
     */
    public function nowMs(): float;

    /**
     * Returns the memory in use, in bytes.
     */
    public function memoryBytes(): int;
}
