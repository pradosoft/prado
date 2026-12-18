# Util/TStdOutLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TStdOutLogRoute`**

## Class Info
**Location:** `framework/Util/TStdOutLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Since:** 4.3.0

## Overview
`TStdOutLogRoute` writes colorized log entries to STDOUT using `TShellWriter`, making Prado logs visible in the PHP built-in web server's terminal output or in CLI applications. Each entry is written as a level badge on a color background (`[Error]`, colored by level) followed by `[category] message`; the time, prefix, and trace lines of `TLogRoute::formatLogMessage()` are not written. The route writes to the process's standard output, so it is unrelated to the response ([`IOutputLogRoute`](./IOutputLogRoute.md) is not implemented) and it corrupts a web server's log files when used behind one. The `OnlyDevServer` property restricts activation to the PHP built-in web server, preventing console pollution in production.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `OnlyDevServer` | `bool` | `false` | When `true`, the route is active only inside the PHP built-in web server. |

## Behavior

- `getEnabled()` is the parent value, and, with `OnlyDevServer`, also requires the `TWebServerAction::DEV_WEBSERVER_ENV` environment variable (set by the shell `web server` action) to be nonzero.
- `formatLogMessage()` returns `[category] message`; the message goes through `formatMessageText()`, so continuation lines are indented and other control characters are written as `\xNN` while `EscapeControlCharacters` is true (@since 4.3.3). A raw ESC from a logged value therefore cannot reach the terminal.
- Level colors (`TShellWriter` backgrounds): Debug green, Info none, Notice blue, Warning cyan, Error light magenta, Alert magenta, Fatal red, Profile entries light green.

## Configuration

Configured as a `<route>` sub-element inside a `TLogRouter` module, not as a standalone module.

**application.xml:**
```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TStdOutLogRoute" Levels="Debug|Info|Warning|Error" />
  </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TStdOutLogRoute', 'properties' => ['Levels' => 'Debug|Info|Warning|Error']],
            ],
        ],
    ],
];
```

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class
- [`TSysLogRoute`](./TSysLogRoute.md) — syslog-based output route
- [`TLogRouter`](./TLogRouter.md) — module that manages all log routes

## Change Log

- 4.3.3 — The message is escaped by `EscapeControlCharacters`, so a line feed cannot forge an entry and ESC does not reach the terminal (#1728).
