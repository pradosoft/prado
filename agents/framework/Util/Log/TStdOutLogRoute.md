# Util/Log/TStdOutLogRoute

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Log](./INDEX.md) / **`TStdOutLogRoute`**

## Class Info
**Location:** `framework/Util/Log/TStdOutLogRoute.php`
**Namespace:** `Prado\Util\Log`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Since:** 4.3.0

## Overview
`TStdOutLogRoute` writes colorized log entries to STDOUT using `TShellWriter`, making Prado logs visible in the PHP built-in web server's terminal output or in CLI applications. Each log line carries a color-coded level badge. The `OnlyDevServer` property restricts activation to the PHP built-in web server, preventing console pollution in production.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `OnlyDevServer` | `bool` | `false` | When `true`, the route is active only inside the PHP built-in web server. |

## Output

`processLogs()` writes each entry as `[Level][Category] message` through the `TShellWriter` that the protected `createWriter()` returns; a test subclass overrides it to capture the output. A non-string message is converted by `TLogRoute::messageToString()`, and the message is escaped by [`EscapeControlCharacters`](./TLogRoute.md#message-escaping), so it cannot send terminal escape sequences.

## Configuration

Configured as a `<route>` sub-element inside a `TLogRouter` module, not as a standalone module.

**application.xml:**
```xml
<modules>
  <module id="log" class="Prado\Util\Log\TLogRouter">
    <route class="Prado\Util\Log\TStdOutLogRoute" Levels="Debug|Info|Warning|Error" />
  </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\Log\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\Log\TStdOutLogRoute', 'properties' => ['Levels' => 'Debug|Info|Warning|Error']],
            ],
        ],
    ],
];
```

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class
- [`TSysLogRoute`](./TSysLogRoute.md) — syslog-based output route
- [`TLogRouter`](./TLogRouter.md) — module that manages all log routes
