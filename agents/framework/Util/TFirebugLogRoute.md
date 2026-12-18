# Util/TFirebugLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TFirebugLogRoute`**

## Class Info
**Location:** `framework/Util/TFirebugLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TBrowserLogRoute`](./TBrowserLogRoute.md)
**Implements:** [`IOutputLogRoute`](./IOutputLogRoute.md) (inherited)
**Since:** 3.1.2

## Overview
`TFirebugLogRoute` sends the batch to a browser console for callback requests only. `processLogs()` returns at once for an empty batch, in `Performance` mode, and unless the service is a `TPageService` with a requested page. For a callback page, it JSON-encodes (`JSON_INVALID_UTF8_SUBSTITUTE`) a list of blocks, a header `['info', 'Tot Time', 'Time    ', '[Level] [Category] [Message]']` followed by `[function, total, delta, message]` per entry, and writes it to the response between the callback debug boundary (`TActivePageAdapter::CALLBACK_DEBUG_HEADER`), which the client-side callback handler logs to the console. A normal page request produces no output. The console function is `info` for Debug, Info, Notice, and Profile, `warn` for Warning, and `error` for Error, Alert, and Fatal (`getFirebugLoggingFunction()`).

The inherited `renderHeader()`, `renderMessage()`, and `renderFooter()` produce an inline `<script>` that calls `console.<fn>()`, but `processLogs()` does not use them. `formatFirebugLogMessage(array $log)` formats `[Level] [category] message` plus the trace lines, with no time and no prefix.

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TFirebugLogRoute" Levels="Warning, Error" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TFirebugLogRoute', 'properties' => ['Levels' => 'Warning, Error']],
            ],
        ],
    ],
];
```

## See Also

- [`TBrowserLogRoute`](./TBrowserLogRoute.md) — parent class for inline HTML log output
- [`TFirePhpLogRoute`](./TFirePhpLogRoute.md) — console route using FirePHP headers
- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — The route logs only for a `TPageService` request with a page; it failed outside a page service (#1591).
- 4.3.3 — Invalid UTF-8 is substituted when the blocks are JSON-encoded; a serialized PHP array was written as JavaScript (#1591).
