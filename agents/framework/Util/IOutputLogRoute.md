# Util/IOutputLogRoute

### Directories
[framework](../INDEX.md) / [Util](INDEX.md) / **`IOutputLogRoute`**

**Location:** `framework/Util/IOutputLogRoute.php`
**Namespace:** `Prado\Util`

## Overview
Marker interface (no methods) for log routes that write their entries into the HTTP response, such as the browser table and the Firebug and FirePHP consoles. `TLogRoute::collectLogs()` forces `$final` to true for an implementing route, so it processes its buffer on every flush instead of waiting for `ProcessInterval`. [`TStdOutLogRoute`](./TStdOutLogRoute.md) writes to standard output and does not implement it.

## See Also

- [`TBrowserLogRoute`](./TBrowserLogRoute.md) — implements this
- [`TFirebugLogRoute`](./TFirebugLogRoute.md) — implements this through `TBrowserLogRoute`
- [`TFirePhpLogRoute`](./TFirePhpLogRoute.md) — implements this
- [`TLogRoute`](./TLogRoute.md) — the abstract base
