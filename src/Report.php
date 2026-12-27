<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Immutable report, ordered by self time (largest first), then hook and callback name.
 */
final class Report
{
    /** @var list<CallbackStat> */
    private array $stats;

    /**
     * Creates the report.
     *
     * @param list<CallbackStat> $stats the measurements, in any order
     */
    public function __construct(array $stats)
    {
        usort($stats, static function (CallbackStat $a, CallbackStat $b): int {
            if ($a->selfMs !== $b->selfMs) {
                return $b->selfMs <=> $a->selfMs;
            }
            if ($a->hook !== $b->hook) {
                return strcmp($a->hook, $b->hook);
            }

            return strcmp($a->callback, $b->callback);
        });
        $this->stats = $stats;
    }

    /**
     * Returns the ordered entries.
     *
     * @return list<CallbackStat>
     */
    public function stats(): array
    {
        return $this->stats;
    }

    /**
     * Returns the total measured time: the sum of self times, so nested callbacks count once.
     */
    public function totalMs(): float
    {
        $sum = 0.0;
        foreach ($this->stats as $stat) {
            $sum += $stat->selfMs;
        }

        return $sum;
    }

    /**
     * Returns the entries as arrays.
     *
     * @return list<array{hook: string, callback: string, source: string, calls: int, self_ms: float, total_ms: float}>
     */
    public function toArray(): array
    {
        return array_map(static fn(CallbackStat $s): array => $s->toArray(), $this->stats);
    }

    /**
     * Returns the report as JSON; the same measurements always give the same bytes.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }
}
