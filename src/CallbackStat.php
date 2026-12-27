<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Aggregated measurements of one callback on one hook.
 */
final readonly class CallbackStat
{
    /**
     * Creates the entry.
     *
     * @param string $hook hook name
     * @param string $callback readable callback name
     * @param string $source `core`, `plugin: <folder>` or `theme: <folder>`
     * @param int $calls number of calls
     * @param float $selfMs time spent in the callback without nested callbacks
     * @param float $totalMs time spent in the callback including nested callbacks
     * @param int $memoryBytes memory growth during the calls, never negative
     */
    public function __construct(
        /** Hook name. */
        public string $hook,
        /** Readable callback name. */
        public string $callback,
        /** Origin of the callback. */
        public string $source,
        /** Number of calls. */
        public int $calls,
        /** Self time in milliseconds. */
        public float $selfMs,
        /** Total time in milliseconds. */
        public float $totalMs,
        /** Memory growth in bytes. */
        public int $memoryBytes = 0,
    ) {}

    /**
     * Returns the entry with the keys of the JSON report.
     *
     * @return array{hook: string, callback: string, source: string, calls: int, self_ms: float, total_ms: float}
     */
    public function toArray(): array
    {
        return [
            'hook' => $this->hook,
            'callback' => $this->callback,
            'source' => $this->source,
            'calls' => $this->calls,
            'self_ms' => round($this->selfMs, 3),
            'total_ms' => round($this->totalMs, 3),
        ];
    }
}
