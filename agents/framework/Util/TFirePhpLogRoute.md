# Util/TFirePhpLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TFirePhpLogRoute`**

## Class Info
**Location:** `framework/Util/TFirePhpLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Implements:** [`IOutputLogRoute`](./IOutputLogRoute.md)
**Since:** 3.1.5

## Overview
`TFirePhpLogRoute` sends the batch through the FirePHP library (`\FirePHP`, a separate dependency) as response headers: a collapsed group labeled `GroupLabel`, an opening `Time,  Message` line, one `fb()` call per entry (`+<delta>: <message>`, the category as the label, the `(line N)` suffix removed, a non-string message as a dump), and the cumulated time. It writes nothing for an empty batch or in `Performance` mode. When PHP has already sent the headers (`getHeadersSent()`, @since 4.3.3, wraps `headers_sent()`), it echoes a red notice and falls back to a [`TBrowserLogRoute`](./TBrowserLogRoute.md) table.

## Constants and Properties

| Name | Default | Description |
|------|---------|-------------|
| `DEFAULT_LABEL` | `'Prado\Util\TLogRouter(TFirePhpLogRoute)'` | Constant used when `GroupLabel` is unset. |
| `GroupLabel` | `DEFAULT_LABEL` | Label of the FirePHP group. |

## Level Mapping (`translateLogLevel()`)

| Prado level | FirePHP level |
|-------------|---------------|
| Info | `INFO` |
| Debug, Notice, Profile entries | `LOG` |
| Warning | `WARN` |
| Error, Alert, Fatal | `ERROR` |

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TFirePhpLogRoute" Levels="Debug, Info, Warning, Error" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TFirePhpLogRoute', 'properties' => ['Levels' => 'Debug, Info, Warning, Error']],
            ],
        ],
    ],
];
```

## See Also

- [`TFirebugLogRoute`](./TFirebugLogRoute.md) — callback-response console route
- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — A non-string message is written as a dump; an array message threw `TypeError` (#1591).
