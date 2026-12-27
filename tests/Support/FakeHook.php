<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests\Support;

/**
 * Small hook table with the shape of WP_Hook: callbacks[priority][id] = function + accepted_args.
 *
 * @internal
 */
final class FakeHook
{
    /** @var array<int, array<string, array{function: callable(string): mixed, accepted_args: int}>> */
    public array $callbacks = [];

    private int $sequence = 0;

    /**
     * @param callable(string): mixed $function
     */
    public function add(callable $function, int $priority = 10, int $acceptedArgs = 1): void
    {
        $this->callbacks[$priority]['cb' . $this->sequence++] = ['function' => $function, 'accepted_args' => $acceptedArgs];
        ksort($this->callbacks);
    }

    public function apply(mixed $value, mixed ...$args): mixed
    {
        foreach ($this->callbacks as $entries) {
            foreach ($entries as $entry) {
                $value = call_user_func_array($entry['function'], array_slice([$value, ...$args], 0, $entry['accepted_args']));
            }
        }

        return $value;
    }
}
