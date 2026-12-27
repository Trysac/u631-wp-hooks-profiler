<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Wraps the callbacks of a hook table shaped like WordPress `WP_Hook` objects
 * (`$hook->callbacks[priority][id] = ['function' => callable, 'accepted_args' => int]`),
 * measures every call and puts the original callbacks back on stop().
 *
 * Callbacks added after start() are not measured.
 */
final class Profiler
{
    /** @var array<string, array<array-key, array<array-key, array{wrapper: \Closure(mixed...): mixed, entry: array<mixed>}>>> */
    private array $originals = [];

    /** @var array<string, array{hook: string, callback: string, source: string, calls: int, self: float, total: float, memory: int}> */
    private array $stats = [];

    /** @var array<int, float> */
    private array $stack = [];

    private bool $running = false;

    /**
     * Creates a profiler for a hook table.
     *
     * @param array<array-key, object> $hooks hook name to hook object with a `callbacks` array
     * @param Clock $clock time and memory source
     * @param int $maxCallbacks maximum number of callbacks wrapped
     */
    public function __construct(
        private readonly array $hooks,
        private readonly Clock $clock = new SystemClock(),
        private readonly int $maxCallbacks = 10000,
    ) {
        if ($maxCallbacks < 1) {
            throw new ProfilerException('invalid_limit', 'maxCallbacks must be at least 1');
        }
    }

    /**
     * Replaces every callback of the hook table with a measuring wrapper.
     *
     * @throws ProfilerException when already started, a hook is malformed or the callback limit is exceeded
     */
    public function start(): void
    {
        if ($this->running) {
            throw new ProfilerException('already_started', 'the profiler is already started');
        }
        $originals = [];
        $plans = [];
        $count = 0;
        foreach ($this->hooks as $key => $hook) {
            $name = (string) $key;
            $callbacks = self::callbacksOf($hook);
            $originals[$name] = [];
            foreach ($callbacks as $priority => $entries) {
                foreach ($entries as $id => $entry) {
                    ++$count;
                    if ($count > $this->maxCallbacks) {
                        throw new ProfilerException('too_many_callbacks', 'the hook table has more callbacks than the limit');
                    }
                    $function = $entry['function'] ?? null;
                    if (!is_callable($function)) {
                        throw new ProfilerException('invalid_callback', 'a hook callback is not callable');
                    }
                    $wrapper = $this->wrap($name, $function);
                    $originals[$name][$priority][$id] = ['wrapper' => $wrapper, 'entry' => $entry];
                    $entry['function'] = $wrapper;
                    $callbacks[$priority][$id] = $entry;
                }
            }
            $plans[$name] = $callbacks;
        }
        foreach ($this->hooks as $key => $hook) {
            self::assign($hook, $plans[(string) $key] ?? []);
        }
        $this->originals = $originals;
        $this->stats = [];
        $this->stack = [];
        $this->running = true;
    }

    /**
     * Puts the original callbacks back and returns the final report.
     *
     * @throws ProfilerException when the profiler is not started
     */
    public function stop(): Report
    {
        if (!$this->running) {
            throw new ProfilerException('not_started', 'the profiler is not started');
        }
        foreach ($this->hooks as $key => $hook) {
            $wrapped = $this->originals[(string) $key] ?? [];
            if (!property_exists($hook, 'callbacks') || !is_array($hook->callbacks)) {
                continue;
            }
            $current = [];
            foreach ($hook->callbacks as $priority => $entries) {
                $current[$priority] = [];
                if (!is_array($entries)) {
                    $current[$priority] = $entries;

                    continue;
                }
                foreach ($entries as $id => $entry) {
                    $saved = $wrapped[$priority][$id] ?? null;
                    if (null !== $saved && is_array($entry) && isset($entry['function']) && $entry['function'] === $saved['wrapper']) {
                        $entry = $saved['entry'];
                    }
                    $current[$priority][$id] = $entry;
                }
            }
            self::assign($hook, $current);
        }
        $this->originals = [];
        $this->running = false;

        return $this->report();
    }

    /**
     * Returns the measurements collected so far.
     */
    public function report(): Report
    {
        $list = [];
        foreach ($this->stats as $s) {
            $list[] = new CallbackStat($s['hook'], $s['callback'], $s['source'], $s['calls'], $s['self'], $s['total'], $s['memory']);
        }

        return new Report($list);
    }

    /**
     * @return array<array-key, array<array-key, array<array-key, mixed>>>
     */
    private static function callbacksOf(object $hook): array
    {
        if (!property_exists($hook, 'callbacks') || !is_array($hook->callbacks)) {
            throw new ProfilerException('invalid_hook', 'a hook has no callbacks array');
        }
        $result = [];
        foreach ($hook->callbacks as $priority => $entries) {
            if (!is_array($entries)) {
                throw new ProfilerException('invalid_hook', 'a hook priority is not an array');
            }
            $result[$priority] = [];
            foreach ($entries as $id => $entry) {
                if (!is_array($entry)) {
                    throw new ProfilerException('invalid_hook', 'a hook entry is not an array');
                }
                $result[$priority][$id] = $entry;
            }
        }

        return $result;
    }

    /**
     * @param array<mixed> $callbacks
     */
    private static function assign(object $hook, array $callbacks): void
    {
        if (property_exists($hook, 'callbacks')) {
            $hook->callbacks = $callbacks;
        }
    }

    /**
     * @param callable(mixed...): mixed $function
     *
     * @return \Closure(mixed...): mixed
     */
    private function wrap(string $hook, callable $function): \Closure
    {
        $name = CallbackInfo::name($function);
        $source = CallbackInfo::classify(CallbackInfo::file($function));

        return function (mixed ...$args) use ($hook, $name, $source, $function): mixed {
            $start = $this->clock->nowMs();
            $memory = $this->clock->memoryBytes();
            $this->stack[] = 0.0;
            try {
                return $function(...$args);
            } finally {
                $elapsed = max(0.0, $this->clock->nowMs() - $start);
                $children = array_pop($this->stack) ?? 0.0;
                $last = count($this->stack) - 1;
                if ($last >= 0) {
                    $this->stack[$last] = ($this->stack[$last] ?? 0.0) + $elapsed;
                }
                $this->record($hook, $name, $source, max(0.0, $elapsed - $children), $elapsed, max(0, $this->clock->memoryBytes() - $memory));
            }
        };
    }

    private function record(string $hook, string $name, string $source, float $self, float $total, int $memory): void
    {
        $key = $hook . '|' . $name . '|' . $source;
        $stat = $this->stats[$key] ?? ['hook' => $hook, 'callback' => $name, 'source' => $source, 'calls' => 0, 'self' => 0.0, 'total' => 0.0, 'memory' => 0];
        $stat['calls'] += 1;
        $stat['self'] += $self;
        $stat['total'] += $total;
        $stat['memory'] += $memory;
        $this->stats[$key] = $stat;
    }
}
