# Util/TFileLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TFileLogRoute`**

## Class Info
**Location:** `framework/Util/TFileLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TLogRoute`](./TLogRoute.md)
**Since:** 3.0

## Overview
`TFileLogRoute` appends each formatted entry (`formatLogMessage()` plus a newline, through `error_log(..., 3, $file)`) to `LogPath/LogFile`. Before writing a batch, it rotates when the file is larger than `MaxFileSize` KB: it deletes `LogFile.<MaxLogFiles>`, shifts `.N` to `.N+1`, and renames the current file to `.1`. Rotation is checked once per batch, so a file can exceed the limit by the size of one batch.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `LogPath` | `string` | application runtime path | Directory in namespace format. The setter throws `TConfigurationException` `filelogroute_logpath_invalid` unless it resolves to a writable directory. |
| `LogFile` | `string` | `'prado.log'` | File name inside `LogPath`. |
| `MaxFileSize` | `int` | `512` (KB) | Rotation threshold; a value of 0 or less throws `TInvalidDataValueException` `filelogroute_maxfilesize_invalid`. |
| `MaxLogFiles` | `int` | `2` | Number of rotated files kept; less than 1 throws `TInvalidDataValueException` `filelogroute_maxlogfiles_invalid`. |

Setters return `static`.

## Configuration

Configured as a `<route>` element of a [`TLogRouter`](./TLogRouter.md), not as a standalone module.

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TFileLogRoute" Levels="Warning, Error, Fatal" LogPath="Application.Logs" LogFile="app.log" MaxFileSize="1024" MaxLogFiles="5" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TFileLogRoute', 'properties' => ['Levels' => 'Warning, Error, Fatal', 'LogFile' => 'app.log']],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- Entries are escaped by `EscapeControlCharacters` (default true), so each entry occupies its own lines, and a multi-line message is indented by four spaces.
- `LogPath` is read from the application runtime path on first use; set it in namespace format, not as a file path.
- Rotation is not locked between concurrent requests.

## See Also

- [`TLogRoute`](./TLogRoute.md) — abstract base class, filters, and message formatting
- [`TLogRouter`](./TLogRouter.md) — module that manages the routes

## Change Log

- 4.3.3 — `setLogPath()`, `setMaxFileSize()`, and `setMaxLogFiles()` keep the old value when validation throws.
