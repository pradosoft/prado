# Util/TLogRoute

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TLogRoute`**

## Class Info
**Location:** `framework/Util/TLogRoute.php`
**Namespace:** `Prado\Util`
**Extends:** [`TApplicationComponent`](../TApplicationComponent.md)
**Since:** 3.0

## Overview
`TLogRoute` is the abstract base for every log output destination. A route receives the entries of the [`TLogger`](./TLogger.md) that pass its `Levels` and `Categories` filters, computes time deltas, buffers the entries, and hands them to the abstract `processLogs()` when a flush is due. Routes are not standalone modules; they are declared as `<route>` elements of a [`TLogRouter`](./TLogRouter.md), which calls `init($config)` on each route and `collectLogs()` on each enabled route when the logger flushes.

To write a custom route, extend `TLogRoute` and implement `processLogs()`. Format an entry with `formatLogMessage()`; do not read `LOG_MESSAGE` as a string, because it can be any value.

## Abstract Method

```php
abstract protected function processLogs(array $logs, bool $final, array $meta);
```

- `$logs` — the buffered entries, each a [`TLogger`](./TLogger.md) entry array (indexes `TLogger::LOG_MESSAGE` ... `LOG_PID`) with three keys added by `filterLogs()`: `delta` (seconds until the next entry of the same process, or `'?'` for the last; for profile entries the time since the previous matching profile entry), `total` (seconds since `REQUEST_TIME_FLOAT`; the cumulated profile time for profile entries), and, in [`TBrowserLogRoute`](./TBrowserLogRoute.md), `even`.
- `$final` — true on the last flush of the request, and forced true for an [`IOutputLogRoute`](./IOutputLogRoute.md).
- `$meta` — `['maxdelta' => largest numeric delta, 'total' => largest total]` of the batch.

## Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `Levels` | `?int` | `null` (all) | Bitmask of `TLogger` levels. Setter takes an int (validated against the known level bits; `TConfigurationException` `logroute_bad_level` otherwise), or a `\|`/`,` separated string or array of names, case-insensitive, `_` equal to a space: `debug`, `info`, `notice`, `warning`, `error`, `alert`, `fatal`, `profile`, `profile begin`, `profile end`. Unknown names are ignored. |
| `Categories` | `?array` | `[]` (all) | Setter takes an array or a comma-separated string; empty items are dropped. A category matches by exact equality, or by prefix when it ends with `*` (`Prado\Web*`). A `!` or `~` prefix excludes; with only exclusions every other category passes. |
| `Enabled` | `bool\|callable` | `true` | The getter evaluates a callable as `$callable($route)` on each flush. [`TLogRouter`](./TLogRouter.md) skips a disabled route. |
| `ProcessInterval` | `int` | `1000` | Buffered entries that trigger `processLogs()` before the final flush; `0` or less waits for the final flush. |
| `PrefixCallback` | `callable` | `null` | `$fn(array $log, string $prefix): string` replaces the default prefix; a non-callable throws `TConfigurationException` `logroute_bad_prefix_callback`. |
| `DisplaySubSeconds` | `bool` | `false` | Appends the fractional seconds to the entry time. |
| `EscapeControlCharacters` | `bool` | `true` | Escapes control characters in a formatted message (below). @since 4.3.3 |
| `LogCount` | `int` | — | Read-only; the number of buffered entries. |

Setters return `static`.

## Methods

| Method | Description |
|--------|-------------|
| `init($config)` | Hook called by `TLogRouter::addRoute()`; empty here. |
| `collectLogs(null\|bool\|TLogger $logger = null, bool $final = false)` | Pulls `getLogs($Levels, $Categories)` from the logger, runs `filterLogs()`, buffers, and calls `processLogs()` when `$final` or the buffer reaches `ProcessInterval`. A bool first argument is the `$final` flag. `ProcessInterval` is suspended while `processLogs()` runs. |
| `filterLogs(&$logs)` | Computes `delta` and `total`, labels profile entries `Profile Begin: ` / `Profile End: `, and removes the `TLogger::LOGGED` copies of profile-begin entries. |
| `formatLogMessage(array $log): string` | `<time> <prefix>[<Level>] [<category>] <message>`, followed by one `in file:line` line per trace, indented by four spaces. |
| `getLogPrefix(array $log): string` | `[ip][user][sessionID]`, plus `[pid:N]` for an entry of another process; without an application only `[REMOTE_ADDR]` or `''`. Passed through `PrefixCallback`. |
| `static getLogColor(float $normalizedTime): array` | RGB triple for a time delta heat map, used by [`TBrowserLogRoute`](./TBrowserLogRoute.md). |

Protected helpers: `getLevelName($level)` (`'Unknown'` for an unmapped level), `getLevelValue($name)`, `getTime(float)`, and, @since 4.3.3, `formatMessageText($message)`, `messageToString($message)`, and `escapeMessage($message)`.

## Message Formatting (@since 4.3.3)

`messageToString()` returns a string as is, a `Throwable` as `(string) $e`, and any other value as a [`TVarDumper`](./TVarDumper.md) dump. `formatMessageText()` then calls `escapeMessage()` while `EscapeControlCharacters` is true, so a logged value cannot forge an entry or inject terminal escape sequences:

| Characters | Written as |
|------------|------------|
| LF, CR LF | a line feed and four spaces (the indentation the trace lines use) |
| Tab | itself |
| other C0 controls (including ESC and a lone CR), DEL | `\xNN`, two upper-case hex digits |

A route whose output is not line-based, or a parser that needs the raw lines, sets `EscapeControlCharacters="false"`. Routes that override `formatLogMessage()` ([`TStdOutLogRoute`](./TStdOutLogRoute.md), [`TSysLogRoute`](./TSysLogRoute.md)) call `formatMessageText()` too; [`TFirebugLogRoute`](./TFirebugLogRoute.md) and the HTML routes call `messageToString()` and encode their own output.

## Level Constants

Defined on [`TLogger`](./TLogger.md): `DEBUG` 0x01, `INFO` 0x02, `NOTICE` 0x04, `WARNING` 0x08, `ERROR` 0x10, `ALERT` 0x20, `FATAL` 0x40, `PROFILE` 0x100, `PROFILE_BEGIN` 0x300, `PROFILE_END` 0x500; `PROFILE_BEGIN_SELECT` 0x200 and `PROFILE_END_SELECT` 0x400 select only the begin or end entries (the route names `profile begin` and `profile end` map to these); `LOGGED` 0x8000 marks a re-sent profile-begin entry.

## Built-in Routes

| Route | Output |
|-------|--------|
| [`TFileLogRoute`](./TFileLogRoute.md) | Rotating log file |
| [`TDbLogRoute`](./TDbLogRoute.md) | Database table, with query and purge helpers |
| [`TEmailLogRoute`](./TEmailLogRoute.md) | One plain-text mail per flush |
| [`TBrowserLogRoute`](./TBrowserLogRoute.md) | HTML table in the response (`IOutputLogRoute`) |
| [`TFirebugLogRoute`](./TFirebugLogRoute.md) | Callback-response debug block for the Firebug console (`IOutputLogRoute`) |
| [`TFirePhpLogRoute`](./TFirePhpLogRoute.md) | FirePHP response headers (`IOutputLogRoute`) |
| [`TStdOutLogRoute`](./TStdOutLogRoute.md) | Colorized standard output for the shell or the PHP dev server |
| [`TSysLogRoute`](./TSysLogRoute.md) | Operating system syslog |
| [`TPsrLogRoute`](./Log/TPsrLogRoute.md) | Any PSR-3 logger (@since 4.3.3) |

## Configuration

```xml
<modules>
  <module id="log" class="Prado\Util\TLogRouter">
    <route class="Prado\Util\TFileLogRoute" Levels="Warning, Error, Fatal" Categories="Prado\Web*, !Prado\Web\UI*" />
  </module>
</modules>
```

```php
return [
    'modules' => [
        'log' => [
            'class' => 'Prado\Util\TLogRouter',
            'routes' => [
                ['class' => 'Prado\Util\TFileLogRoute', 'properties' => ['Levels' => 'Warning, Error, Fatal']],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- **Buffering** — entries accumulate in `$_logs`; `processLogs()` runs when the buffer reaches `ProcessInterval` or on the final flush, never per entry. An [`IOutputLogRoute`](./IOutputLogRoute.md) is always processed as final, so it writes on every flush.
- **Exact category match** — `Categories="Prado\Web"` matches only that category; write `Prado\Web*` for the subtree. (The `TLogger::getLogs()` doc block says "starts with", but the filter requires a trailing `*`.)
- **`Enabled` as callable** — `function ($route) { return PHP_SAPI !== 'cli'; }` toggles the route per flush.
- **Profile entries** — a begin entry that has no matching end is sent to the route on each flush with `LOGGED` set and is dropped before `processLogs()`; the route sees it once its end arrives.
- **PHP configuration** — `properties` are applied with `setSubproperty()`, so `'Levels' => ...` and nested subproperties work.

## Change Log

- 4.3.3 — `formatLogMessage()` escapes control characters and indents continuation lines, so a line feed in a message cannot forge an entry (#1728).
- 4.3.3 — A non-string message is converted by the new `messageToString()`; browser routes no longer throw `TypeError` on an array message (#1591).
