# wp-hooks-profiler

Measures the time and memory of each WordPress action and filter callback and shows which plugin or theme file makes a page slow.

## Problem

A slow WordPress page is usually one callback among hundreds, and the total time does not show which one. `Profiler` wraps the callbacks of a hook table, measures each call and groups the cost by callback and by plugin or theme folder.

## Status

The library has no runtime dependencies and uses only the PHP standard library. Its tests use a small hook table with the same shape as `WP_Hook` (`callbacks[priority][id] = ['function' => ..., 'accepted_args' => ...]`). It has not been run inside a WordPress site.

## Install

The package is not published on Packagist. Install it from the repository:

```bash
composer config repositories.wp-hooks-profiler vcs https://github.com/Trysac/u631-wp-hooks-profiler
composer require trysac/u631-wp-hooks-profiler:dev-main
```

Requires PHP 8.4 or later.

## Usage

```php
require 'vendor/autoload.php';

use Trysac\WpHooksProfiler\Profiler;

$hook = new class {
    public array $callbacks = [10 => ['a' => ['function' => 'strtoupper', 'accepted_args' => 1]]];
};
$profiler = new Profiler(['init' => $hook]);
$profiler->start();
$hook->callbacks[10]['a']['function']('x');
echo $profiler->stop()->toJson();
```

In WordPress, pass `$wp_filter` as the hook table.

## Public API

- `new Profiler(array $hooks, Clock $clock = new SystemClock(), int $maxCallbacks = 10000)`: `$hooks` maps a hook name to an object with a `callbacks` array. Throws `ProfilerException` with code `invalid_limit` when `$maxCallbacks` is below 1.
- `Profiler::start(): void`: replaces every callback with a measuring wrapper. Throws `already_started`, `invalid_hook`, `invalid_callback` or `too_many_callbacks`. If it throws, the hook table is left unchanged.
- `Profiler::stop(): Report`: puts the original callbacks back and returns the report. Throws `not_started` when the profiler is not running.
- `Profiler::report(): Report`: returns the measurements collected so far.
- `Report::stats(): list<CallbackStat>`, `Report::totalMs(): float` (the sum of self times), `Report::toArray()` and `Report::toJson(): string`.
- `CallbackStat`: public readonly fields `hook`, `callback`, `source`, `calls`, `selfMs`, `totalMs`, `memoryBytes`.
- `Clock`: interface with `nowMs(): float` and `memoryBytes(): int`. `SystemClock` is the default implementation.
- `ProfilerException`: extends `RuntimeException`; `errorCode` is a stable machine-readable code. The message is capped at 200 characters.

Measurement rules:

- Self time excludes nested callbacks; total time includes them. `Report::totalMs()` sums self times, so nested hooks are counted once.
- Names are `my_function`, `My\Class::method`, `closure at plugin.php:12` or `Class::__invoke` for invokable objects.
- Source is `plugin: <folder>` for paths under `wp-content/plugins/`, `theme: <folder>` for paths under `wp-content/themes/`, and `core` otherwise.
- Entries are ordered by self time, largest first, then by hook and callback name.
- `Report::toJson()` is a list of objects with the keys `hook`, `callback`, `source`, `calls`, `self_ms` and `total_ms`. Times are rounded to 3 decimals, and the same measurements always give the same bytes.
- Memory is the growth of `memory_get_usage()` during each call, never negative. It is process-wide, so concurrent allocations are included.
- Callbacks added after `start()` are not measured. When the hook table holds more than `$maxCallbacks` callbacks, `start()` throws `too_many_callbacks` before wrapping anything, so the table is left unchanged.

See [docs/SECURITY.md](docs/SECURITY.md) for the threat model and the limits of the library.

## Cost of the profiler

The test `ProfilerTest::testOverheadOf10000Calls` fires a hook with one callback 10000 times without and with the profiler, using `hrtime`, and asserts that the added cost per call stays under 1 ms.

Measured on 2026-12-27, machine: Windows 11 Home 10.0.26300, PHP 8.4.28 (NTS, x64), CPU model not recorded. Method: the same loop as the test (one callback, 10000 calls without and with `start()`), repeated 3 times in a separate PHP process; added cost per call: 1.237 µs, 1.099 µs and 1.021 µs. The test itself passes with the 1 ms bound.

## How to verify

```bash
composer install
php vendor/bin/phpunit
```

## License

MIT.
