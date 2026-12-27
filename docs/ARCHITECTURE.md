# Architecture

`wp-hooks-profiler` is a small library with no runtime dependencies. Its code lives in `src/` in the namespace `Trysac\WpHooksProfiler`.

- `Profiler` replaces, in place, the `function` of every entry of a `WP_Hook`-shaped table with a closure that measures the call. Priorities, ids, order and `accepted_args` are not changed, so arguments and return values pass through unchanged. `start()` first builds the complete replacement plan and only then assigns it, so a failure leaves the table unchanged. `stop()` assigns the original `callbacks` arrays back to each hook object that still has a `callbacks` property.
- A stack of child times gives self time. When a wrapper exits, its elapsed time is added to the parent frame, and self time is elapsed minus children. The wrapper runs the callback inside a `try`/`finally` block, so a throwing callback is measured and the same exception propagates.
- `CallbackInfo` builds readable callback names through Reflection and classifies the defining file as `plugin: <folder>`, `theme: <folder>` or `core`.
- `Report` and `CallbackStat` are immutable results. `Report` sorts entries by self time, then by hook and callback name. `CallbackStat::toArray()` rounds times to 3 decimals for stable JSON.
- `Clock` is an injected interface. `SystemClock` uses `hrtime` and `memory_get_usage()`. Tests inject `FakeClock` so results are deterministic.
- Limits: at most `$maxCallbacks` (default 10000) callbacks are wrapped. Callbacks added after `start()` are not wrapped.

The WordPress API is not called. Tests use a hook table double (`tests/Support/FakeHook.php`) with the same shape as `WP_Hook`.
