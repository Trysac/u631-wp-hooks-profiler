# Stack

## Used

| Tool | Why |
|---|---|
| PHP 8.4 | Security support until 2028-12-31; `declare(strict_types=1)` in every file; `ReflectionMethod::createFromMethodName` and `never` are used. |
| Composer 2 | The standard package manager; PSR-4 autoloading for `Trysac\WpHooksProfiler`. |
| PHPUnit | Unit and property-style tests in `tests/`. |
| Standard library only | `hrtime`, `memory_get_usage`, Reflection and `json_encode`; no runtime dependencies. |

## Discarded

| Tool | Why not |
|---|---|
| Eris (property testing) | Seeded loops with `mt_srand` give reproducible generated cases without another dependency. |
| phpDocumentor | Docblocks are kept short and are read directly in the source. |
| A `version` in composer.json | Packagist reads the version from the release tag. |
