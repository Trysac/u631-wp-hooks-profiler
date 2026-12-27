# Testing

## Running

```sh
composer install
php vendor/bin/phpunit
```

## Test files

- `tests/ProfilerTest.php`: the public behaviour of `Profiler`. It covers report ordering by self time, nested hooks counted once, filters keeping their value and argument count, a throwing callback being measured and rethrown, priority and order staying the same with and without the profiler, `stop()` restoring the original hook table, callbacks added after `start()` not being measured, recursive hooks, memory and call counts, source assignment from fixture files, lifecycle errors (`not_started`, `already_started`, `invalid_limit`), malformed hooks rejected without changing the table, and the 10000-call overhead test.
- `tests/ProfilerPropertiesTest.php`: a seeded loop of 20 rounds with random durations. It checks that the report total equals the sum of durations and that entries are ordered by self time.
- `tests/CallbackInfoTest.php`: readable names for strings, static methods, instance methods, invokable objects, anonymous classes, closures and first-class callables; `classify` for plugin, theme and core paths; and `file` for callbacks that have a file.
- `tests/ReportTest.php`: ordering by self time then names, the documented JSON keys, deterministic JSON bytes and the empty report.
- `tests/SystemClockTest.php`: monotonic readings and memory readings from `SystemClock`, and the `ProfilerException` code and 200-character message cap.

## Support files

- `tests/Support/FakeClock.php`: a manually advanced clock for `Clock`.
- `tests/Support/FakeHook.php`: a hook table double with the shape of `WP_Hook`.
- `tests/Support/Handler.php`: a class with instance, static and invokable callbacks.
- `tests/fixtures/wp-content/plugins/shop/shop.php` and `tests/fixtures/wp-content/themes/base/functions.php`: files that return closures, used to check plugin and theme classification.

## Policy

- Tests use no network and no wall clock in the profiler tests; they inject `FakeClock`. `SystemClockTest` and the overhead test read the real clock.
- Tests use only the public API and the support doubles, and they assert return values, exceptions and error codes.

## Layout

Tests live in `tests/` in the namespace `Trysac\WpHooksProfiler\Tests`, one `*Test.php` class per area. Support classes are in `tests/Support/` and fixtures in `tests/fixtures/`.
