# Profile by wrapping callbacks in place in the hook table

Status: accepted (generated, pending human review)

## Context

WordPress runs hook callbacks from WP_Hook::callbacks. We need per-callback time and memory without changing priorities, order, arguments or return values, and without depending on WordPress.

## Decision

Profiler replaces the function of each entry with a measuring closure, keeps priority, id and accepted_args, and restores the original arrays on stop(). A stack of child times separates self time from total time. Time and memory come from an injected Clock.

## Consequences

Results are deterministic in tests and nested hooks are not counted twice. Callbacks added after start() are not measured, and wrapped callbacks are not removable by their original identity while profiling. The number of wrapped callbacks is capped.
