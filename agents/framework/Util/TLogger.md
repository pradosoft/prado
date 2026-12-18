# Util/TLogger

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TLogger`**

## Class Info
**Location:** `framework/Util/TLogger.php`
**Namespace:** `Prado\Util`
**Extends:** [`TComponent`](../TComponent.md)
**Since:** 3.0

## Overview
`TLogger` records log entries in memory and retrieves them with filters. The application owns one logger, `Prado::getLogger()`. [`TLogRouter`](./TLogRouter.md) attaches to its `onFlushLogs` event and feeds the entries to [`TLogRoute`](./TLogRoute.md) objects, which write them to files, databases, mail, the browser, and so on. The logger flushes at the end of the request, from a shutdown function, and whenever it holds `FlushCount` entries.

## Constants

| Group | Constants |
|-------|-----------|
| Levels | `DEBUG` 0x01, `INFO` 0x02, `NOTICE` 0x04, `WARNING` 0x08, `ERROR` 0x10, `ALERT` 0x20, `FATAL` 0x40 |
| Profiling (@since 4.3.0) | `PROFILE` 0x100, `PROFILE_BEGIN` 0x300, `PROFILE_END` 0x500; `PROFILE_BEGIN_SELECT` 0x200 and `PROFILE_END_SELECT` 0x400 select only the begin or end entries; `LOGGED` 0x8000 flags a profile-begin entry that has been flushed |
| Entry indexes | `LOG_MESSAGE` 0, `LOG_LEVEL` 1, `LOG_CATEGORY` 2, `LOG_TIME` 3 (`microtime(true)`), `LOG_MEMORY` 4, `LOG_CONTROL` 5 (client ID or null), `LOG_TRACES` 6 (@since 4.3.0, array or null), `LOG_PID` 7 (@since 4.3.0) |

## Logging

```php
Prado::log('message', TLogger::WARNING, 'MyApp\Module');  // static helper; its default category is 'Uncategorized', null uses the calling class
Prado::getLogger()->log($any, TLogger::ERROR, 'MyApp\Module', $control);
```

`log(mixed $token, int $level, ?string $category = null, mixed $ctl = null): ?float`

- `$token` can be any value; routes convert a non-string with `messageToString()` (a `Throwable` as a string, anything else as a [`TVarDumper`](./TVarDumper.md) dump).
- `$ctl` is a `TControl` (its client ID is stored) or a string.
- A null `$category` becomes `callingCategory()` (@since 4.3.3): the class of the calling object (including a closure bound to one), else the class that declares the calling static method, else the logger's own class for a function, an unbound closure, or a script.
- With `TraceLevel > 0`, the entry stores up to that many backtrace frames outside `PRADO_DIR`.
- The first call registers `onFlushLogs` on the application's `onEndRequest` (priority 20); the constructor registers a shutdown function unless `$flushShutdown` is false.
- Profiling: log `PROFILE_BEGIN` and `PROFILE_END` with the same message and process; `log()` of the end returns the elapsed seconds, otherwise null. Begin entries wait in a separate retained list until the end arrives; a flush marks unmatched ones `LOGGED` and re-sends them to the routes each flush, which strip them before `processLogs()`. If the retained list reaches `FlushCount`, it is deleted and a warning `Too many retained profiler logs` is logged. The behavior filter event `dyProfilerRename` (called with `callBehaviorsFilter()`) can rename the profile key `[message][pid]`.

## Properties (@since 4.3.0)

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `FlushCount` | `int` | `1000` | Entries held before `onFlushLogs` is raised; `0` disables it. |
| `TraceLevel` | `int` | `0` | Backtrace frames kept per entry; `0` keeps none. |

`getLogCount(null|bool|int $selector = null): int` counts held entries: `null` the entries a route will receive (regular plus not yet flushed profile begins), `0` all including `LOGGED` ones, `true` regular entries only, `false` retained profile begins. `getLoggedProfileLogCount()` counts the retained begins already flushed.

## Retrieving and Deleting

```php
$logger->getLogs(?int $levels = null, null|array|string $categories = null, null|array|string $controls = null, null|int|float $timestamp = null, ?int $pid = null): array
$logger->deleteLogs(/* same filters */): array   // removes and returns the matching regular entries
$logger->mergeLogs(array $logs): void             // @since 4.3.0, re-adds entries, clearing LOGGED
$logger->deleteProfileLogs(): array               // @since 4.3.0
```

Filters combine with AND, and results are sorted by time. `$levels` is a bitmask. `$categories` and `$controls` match an entry's category or control ID by exact equality, or by prefix with a trailing `*`; a leading `!` or `~` excludes (only exclusions: everything else passes). `$timestamp` keeps entries at or before it, and `$pid` entries of that process (@since 4.3.0). `getLogs()` also returns the retained profile begins; `deleteLogs()` does not touch them.

## Events

| Event | Description |
|-------|-------------|
| `onCollectLogs(bool $final = false)` | (@since 4.3.0) Raised first on a flush so other components, such as forked-process capture, can `mergeLogs()` their entries. |
| `onFlushLogs($sender = null, $final = null)` | (@since 4.3.0) Raised by the end-of-request handler, the shutdown function, and at `FlushCount`. Entries logged by handlers during the flush are held aside and re-added afterward; the regular entries are deleted after the handlers run, and the retained profile begins are flagged `LOGGED`. A flush inside a flush returns at once. |

## Patterns & Gotchas

- **Use consistent categories** — filters need exact names or `Name*`; without the `*` a filter matches only an equal category.
- **Manual flush** — call `$logger->onFlushLogs()` to push entries to the routes mid-request.
- **Long-running scripts** — keep `FlushCount` positive so entries do not accumulate; a `TraceLevel` above 0 adds memory per entry.
- **Routes** — see [`TLogRoute`](./TLogRoute.md) for the built-in destinations and [`TPsrLogger`](./Log/TPsrLogger.md) for a PSR-3 front end.

## Change Log

- 4.3.3 — A static, function, or script caller logs under a default category instead of throwing `TypeError` (#1507).
- 4.3.3 — Profile names use `callBehaviorsFilter('dyProfilerRename', ...)`; a behavior that ignored the event left the name null (#1500).
