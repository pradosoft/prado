# Util/Log/TLogRoute

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Log](./INDEX.md) / **`TLogRoute`**

## Class Info
**Location:** `framework/Util/Log/TLogRoute.php`
**Namespace:** `Prado\Util\Log`

## Overview
`TLogRoute` is the abstract base for all log output destinations. A route receives a filtered subset of log entries and sends them somewhere (file, database, email, browser, stdout, etc.). Routes are registered with `TLogRouter`.

Subclass `TLogRoute` and implement `processLogs()` to create a custom route.

## Abstract Method

```php
abstract protected function processLogs(array $logs, bool $final, array $meta): void;
```

`$logs` is an array of filtered log entries. `$final` is true on the last flush (end-of-request). `$meta` contains aggregate info: `['total' => totalTime, 'counts' => [...]]`.

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `Levels` | int\|string\|array | null (all) | Bitmask, or level names separated by `\|` or `,`, to include. An unknown bit or name throws `TConfigurationException` (4.4.0); empty names are skipped. |
| `Categories` | string | '' (all) | Comma-separated category prefixes; prefix with `!` or `~` to exclude |
| `Enabled` | bool\|callable | true | Toggle route on/off; callable receives `($route, $logs)` |
| `ProcessInterval` | int | 1000 | Batch logs before calling `processLogs()` |
| `PrefixCallback` | callable | null | Custom log prefix formatter |
| `DisplaySubSeconds` | bool | false | Include sub-second precision in timestamps |
| `EscapeControlCharacters` | bool | true | `formatLogMessage()` keeps the message on its entry's lines (4.4.0); false for output that is not line-based |
| `MaxDelta` | float | 0 | Maximum time delta to include (0 = unlimited) |

## Key Methods

```php
$route->collectLogs(?TLogger $logger, bool $final): void  // called by TLogRouter
$route->getLogCount(): int
$route->getLevels(): ?int
$route->setLevels(int|string|array $levels): static   // 'Debug|Warning|Error' or bitmask; unknown names throw
$route->getCategories(): ?array
$route->setCategories(string $categories): static // 'Prado.Web,!Prado.Web.UI'
$route->getEnabled(): bool
$route->setEnabled(bool|callable $value): static
$route->getLogPrefix(array $log): string         // formats log entry prefix
$route->formatLogMessage(array $log): string     // time, prefix, level, category, message, traces
$route->messageToString(mixed $message): string  // protected; a Throwable as its string, other non-strings as a TVarDumper dump
$route->formatMessageText(mixed $message): string // protected; messageToString(), then escapeMessage() while EscapeControlCharacters
$route->escapeMessage(string $message): string   // protected; see Message escaping
```

## Message escaping

`formatLogMessage()` of `TLogRoute`, `TStdOutLogRoute` and `TSysLogRoute` passes the message through `formatMessageText()`. While `EscapeControlCharacters` is true, `escapeMessage()` rewrites it:

| Characters | Written as |
|---|---|
| LF, CR LF | LF and four spaces, as the trace lines are indented |
| Tab | itself |
| other C0 controls (ESC, NUL, a lone CR), DEL | `\xNN` |

- A line feed in a logged value (a header, a user name, a path) cannot start a forged entry at the first column, and an ESC sequence does not reach the terminal of whoever tails the file.
- A `Throwable` keeps one indented line per stack frame. A parser that splits entries on a leading timestamp is unaffected.
- Only the message is escaped; the prefix, category, and traces are not. A backslash is kept, so `\x1B` in a message is ambiguous with an escaped ESC.
- `TBrowserLogRoute` HTML-encodes; without `AddPrefix` it uses `messageToString()` and is not escaped. `TPsrLogRoute` with `FormatMessage` false sends the raw message.

## Level Constants (from TLogger)

```php
TLogger::DEBUG   = 0x01    TLogger::INFO    = 0x02    TLogger::NOTICE  = 0x04
TLogger::WARNING = 0x08    TLogger::ERROR   = 0x10    TLogger::ALERT   = 0x20
TLogger::FATAL   = 0x40
TLogger::PROFILE = 0x40000  TLogger::PROFILE_BEGIN = 0x80000  TLogger::PROFILE_END = 0x100000
```

## Built-in Log Routes

### TFileLogRoute

```xml
<route class="Prado\Util\Log\TFileLogRoute"
       File="protected/runtime/app.log"
       MaxFileSize="1024"
       MaxLogFiles="5"
       Levels="Warning|Error" />
```

| Property | Description |
|----------|-------------|
| `File` | Log file path (default: `runtime/prado.log`) |
| `MaxFileSize` | Max file size in KB before rotation (default: 1024) |
| `MaxLogFiles` | Number of rotated files to keep (default: 5) |

### TDbLogRoute

```xml
<route class="Prado\Util\Log\TDbLogRoute"
       ConnectionID="db"
       LogTableName="prado_log" />
```

| Property | Description |
|----------|-------------|
| `ConnectionID` | ID of `TDbConnection` module |
| `LogTableName` | Database table name (default: `pradolog`) |
| `AutoCreateLogTable` | Auto-create table if missing (default: true) |

### TEmailLogRoute

```xml
<route class="Prado\Util\Log\TEmailLogRoute"
       SentFrom="app@example.com"
       Emails="admin@example.com"
       Subject="Application Error"
       Levels="Error|Fatal" />
```

| Property | Description |
|----------|-------------|
| `SentFrom` | From email address |
| `Emails` | Comma-separated recipient addresses |
| `Subject` | Email subject (default: `TEmailLogRoute::DEFAULT_SUBJECT`) |

### TBrowserLogRoute

Injects an HTML debug panel into the page output.

```xml
<route class="Prado\Util\Log\TBrowserLogRoute" Levels="Debug|Info|Warning|Error" />
```

Includes profiling timers when `PROFILE_BEGIN`/`PROFILE_END` pairs are present.

### TStdOutLogRoute

Writes to stdout/stderr. Used in CLI context.

```xml
<route class="Prado\Util\Log\TStdOutLogRoute" />
```

### TFirePhpLogRoute / TFirebugLogRoute

Send logs to browser extension (FirePHP / Firebug). Requires the corresponding browser extension.

### TSysLogRoute

Sends to the OS `syslog()`. Level mapping: `DEBUG`→`LOG_DEBUG`, `INFO`→`LOG_INFO`, etc.

```xml
<route class="Prado\Util\Log\TSysLogRoute" Levels="Error|Fatal" />
```

## Configuration

`TLogRoute` is abstract and is not configured as a standalone module. Concrete subclasses are registered as `<route>` sub-elements of a `TLogRouter` module. All subclasses follow the same pattern.

**application.xml:**
```xml
<modules>
  <module id="log" class="Prado\Util\Log\TLogRouter">
    <route class="Prado\Util\Log\TFileLogRoute" Levels="error,warning" LogFile="app.log" />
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
                ['class' => 'Prado\Util\Log\TFileLogRoute', 'properties' => ['Levels' => 'error,warning', 'LogFile' => 'app.log']],
            ],
        ],
    ],
];
```

## Patterns & Gotchas

- **`processLogs()` only called on flush** — logs accumulate in `$_logs` until `ProcessInterval` is reached or `$final=true`. Do not assume immediate delivery.
- **Category exclusion** — prefix with `!` or `~` to exclude: `'Prado.Web,!Prado.Web.UI'` includes all `Prado.Web.*` but not `Prado.Web.UI.*`.
- **`Enabled` as callable** — useful for conditional routing: `function(TLogRoute $route): bool { return php_sapi_name() !== 'cli'; }`.
- **Custom prefix** — `setPrefixCallback(callable $fn)` where `$fn(array $log, string $prefix): string`; receives the raw log entry array and the computed prefix.
- **Test seams** — the routes reach mail, STDOUT, the syslog, and the HTTP header state through protected methods a test subclass overrides: `TEmailLogRoute::sendMail()`, `TStdOutLogRoute::createWriter()`, `TSysLogRoute::writeSysLog()`, `TFirePhpLogRoute::getHeadersSent()`.
- **`IOutputLogRoute`** — routes that output directly to the HTTP response (e.g., `TBrowserLogRoute`) implement this interface so `TLogRouter` can call them at the right time.
