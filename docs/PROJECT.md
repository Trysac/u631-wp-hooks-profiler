# Project record

## Objective

Measure the time and memory of each WordPress action and filter callback, and show which plugin or theme file makes a page slow. A slow page is usually one callback among hundreds, and the total time does not show which one, so the library groups the cost by callback and by plugin or theme folder.

## Scope

- In scope: wrapping the callbacks of a `WP_Hook`-shaped hook table, measuring self time, total time and memory per call, readable callback names, source classification as plugin, theme or core, an ordered immutable report, and deterministic JSON output. The public API is documented in [README.md](../README.md).
- Out of scope: SQL query profiling, an admin screen, sampling in production, and network calls.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Measured values only; a value that has not been measured stays "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 463755 / 61272      |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.4892              |
