# Security notes

## Threat model

`trysac/u631-wp-hooks-profiler` is a library with no network access and no file or database I/O. It reads callback metadata through Reflection and reads time and memory counters. It does not execute input as code, does not unserialize data and does not build shell commands.

### Defended

- **Malformed hook tables**: `Profiler::start()` rejects a hook without a `callbacks` array, a priority or entry that is not an array, and a callback that is not callable, with `ProfilerException` codes `invalid_hook` and `invalid_callback`. The table is not changed when this happens.
- **Unbounded wrapping**: at most `$maxCallbacks` callbacks are wrapped (default 10000); larger tables fail with `too_many_callbacks`.
- **Error leakage**: exception messages are capped at 200 characters.
- **Behaviour changes**: callbacks receive the same arguments and return the same value, and exceptions are rethrown unchanged.
- **Path disclosure in reports**: report entries contain the callback name, the hook name and the plugin or theme folder name. They do not contain full file paths.
- **Supply chain**: the runtime has no dependencies beyond the PHP standard library. Packages are pinned by the committed `composer.lock`.

### Not defended

- **Callbacks are not sandboxed.** The profiler runs them with the same privileges and side effects as before.
- **Hook table access is not synchronised.** The library is single-process and not thread-safe. Other code that changes the table while profiling is running can make `stop()` restore an outdated state.
- **Unstopped profilers stay active.** If `stop()` is never called, the hook table keeps the wrappers.
- **Memory readings are process-wide.** Memory growth in a callback can include allocations made by other code during the same call, so the memory values are not a precise attribution.
- **Timing data is sensitive to load.** The library does not protect timing values against side-channel observation.

## Publishing

Releases are git tags. The package is not published on Packagist.

To report a vulnerability, see [SECURITY.md](../SECURITY.md).
