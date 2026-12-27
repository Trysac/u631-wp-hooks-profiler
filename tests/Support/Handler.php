<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests\Support;

/**
 * Class with instance, static and invokable callbacks.
 *
 * @internal
 */
final class Handler
{
    public function __invoke(string $value): string
    {
        return $value;
    }

    public static function stat(string $value): string
    {
        return $value;
    }

    public function run(string $value): string
    {
        return $value;
    }
}
