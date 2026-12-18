# Util/Helpers/TProcessHelper

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TProcessHelper`**

## Class Info
**Location:** `framework/Util/Helpers/TProcessHelper.php`
**Namespace:** `Prado\Util\Helpers`
**Since:** 4.3.0
**Uses:** `TNotSupportedException` (`processhelper_no_forking`, `processhelper_no_signals`)

## Overview
`TProcessHelper` is an all-static utility class for process-level operations: forking, signal sending, process priority, command construction, and OS detection. All methods are static; do not instantiate this class. Forking requires the `pcntl` extension (`isForkable()` is `function_exists('pcntl_fork')`); `sendSignal()` uses `posix_kill()` when available and `/usr/bin/kill` otherwise. Methods that call the operating system (`ps`, `renice`, PowerShell, `taskkill`) are separated by platform.

## Constants

```php
TProcessHelper::PHP_COMMAND           = '@php'              // replaced with PHP_BINARY in filterCommand()
TProcessHelper::FX_PREPARE_FOR_FORK   = 'fxPrepareForFork'  // global event before fork
TProcessHelper::FX_RESTORE_AFTER_FORK = 'fxRestoreAfterFork' // global event after fork

// Windows process priority (maps to Linux nice scale):
TProcessHelper::WINDOWS_IDLE_PRIORITY         = 19
TProcessHelper::WINDOWS_BELOW_NORMAL_PRIORITY = 8
TProcessHelper::WINDOWS_NORMAL_PRIORITY       = 0
TProcessHelper::WINDOWS_ABOVE_NORMAL_PRIORITY = -5
TProcessHelper::WINDOWS_HIGH_PRIORITY         = -10
TProcessHelper::WINDOWS_REALTIME_PRIORITY     = -17
```

## OS Detection

```php
TProcessHelper::isSystemWindows(): bool
TProcessHelper::isSystemMacOS(): bool
TProcessHelper::isSystemLinux(): bool
TProcessHelper::isForkable(): bool    // function_exists('pcntl_fork'); false on Windows and when pcntl is unavailable
```

## Forking

```php
$pid = TProcessHelper::fork(bool $captureForkLog = false): int
// Returns: >0 in parent (child PID), 0 in child, -1 on failure
// Throws TNotSupportedException (processhelper_no_forking) when pcntl_fork is unavailable
```

Before forking, raises global `fxPrepareForFork` on the application. Each handler returns null or an array; the arrays are merged with `'pid'` (the `pcntl_fork()` result) into the `$param` that `fxRestoreAfterFork` handlers receive in both the parent and the child. When `$captureForkLog = true` and the application has none yet, it attaches [`TCaptureForkLog`](../Behaviors/TCaptureForkLog.md) (name `TCaptureForkLog::BEHAVIOR_NAME`) to route child-process logs back to the parent. Every child ensures [`TSignalsDispatcher`](../TSignalsDispatcher.md)`::singleton()` so it terminates gracefully on signals.

**Fork lifecycle pattern:**

```php
public function fxPrepareForFork($sender, $param)
{
    $this->_db->close();           // close shared resources before fork
    return ['mydata' => 'value'];  // optional; arrives in $param of fxRestoreAfterFork
}

public function fxRestoreAfterFork($sender, $param)
{
    // $param['pid'] is the fork result; $param['mydata'] === 'value'
    $this->_db->open();    // reconnect in parent; child reconnects lazily
}
```

Always check `isForkable()` before calling `fork()` in portable code.

## Signals

```php
TProcessHelper::sendSignal(int $signal, ?int $pid = null): bool
// Sends $signal to $pid (or the current process if null) with posix_kill(), or `/usr/bin/kill -s`
// without the posix extension. Throws TNotSupportedException (processhelper_no_signals) on Windows.

TProcessHelper::kill(int $pid): bool
// Sends SIGKILL to $pid; on Windows runs `taskkill /F /PID`.

TProcessHelper::isRunning(int $pid): bool
// Is the process alive: signal 0 on POSIX, TASKLIST on Windows.
```

## Process Priority

Linux nice range: `-20` (realtime) to `+19` (idle). Lowering the value (raising the importance) requires privileges. `null` for `$pid` is the current process.

```php
TProcessHelper::getProcessPriority(?int $pid = null): ?int   // null when the process does not exist
TProcessHelper::setProcessPriority(int $priority, ?int $pid = null): bool   // false when the process does not exist or the change is denied
```

On POSIX, the priority is read with `ps -o nice=` and set with `renice` (the result is the `renice` exit code; on macOS the value is made relative to the current priority first). On Windows, PowerShell reads and sets the process `PriorityClass`: [`TProcessWindowsPriority`](TProcessWindowsPriority.md) values map to the `WINDOWS_*_PRIORITY` constants, and a requested priority selects the first class whose threshold it does not exceed: `<= -15` RealTime, `<= -10` High, `<= -5` AboveNormal, `<= 4` Normal, `<= 9` BelowNormal, otherwise Idle.

## Command Construction

```php
TProcessHelper::filterCommand(mixed $command)
// Replaces '@php' with PHP_BINARY (string or array command); wraps a string command in double quotes on Windows.

TProcessHelper::escapeShellArg(string $argument): string
// Cross-platform shell argument escaping (single quotes on POSIX; quoting and %VAR% handling on Windows).

TProcessHelper::isSurroundedBy(string $string, string $prefix): bool
// Is the string wrapped in the prefix and its reverse (helper for escapeShellArg()).

TProcessHelper::exitStatus(int $exitCode): int
// Returns the exit status when the code is a pcntl "exited" status, otherwise the code.
```

## Usage

```php
// Fork a worker process:
$pid = TProcessHelper::fork(captureForkLog: true);
if ($pid === 0) {
    // child process — do work
    exit(0);
}
// parent: register per-PID handler
TSignalsDispatcher::singleton()->attachPidHandler($pid, function($sender, $param) {
    // child exited
});

// Run a CLI command with the correct PHP binary:
$cmd = TProcessHelper::filterCommand('@php prado-cli.php /app cron');
exec($cmd);

// Check if a worker is still alive:
if (!TProcessHelper::isRunning($workerPid)) {
    // restart worker
}
```

## Patterns & Gotchas

- **`@php` placeholder** — use `TProcessHelper::PHP_COMMAND` in command strings; `filterCommand()` replaces it with `PHP_BINARY`, ensuring the right PHP version.
- **`fxPrepareForFork` / `fxRestoreAfterFork`** — always close DB connections before fork to avoid shared socket issues. Any [`TComponent`](../../TComponent.md) can listen to these global events.
- **`isForkable()`** — always check before `fork()` in portable code. Returns `false` where `pcntl_fork` is missing, such as Windows.
- **[`TCaptureForkLog`](../Behaviors/TCaptureForkLog.md)** — routes child-process log entries back to the parent. Pass `captureForkLog: true` to `fork()` to auto-attach it.
- **Late static binding** — the OS checks inside `filterCommand()`, `sendSignal()`, `kill()` and the priority methods call `static::isSystemWindows()`, so a subclass can override the detection.

## See Also

- [`TSignalsDispatcher`](../TSignalsDispatcher.md) — POSIX signal event dispatcher
- [`TForkable`](../Behaviors/TForkable.md) — wires a component's fork event methods to `fork()`
- [`Helpers/INDEX.md`](./INDEX.md)

## Change Log

- 4.3.3 — `getProcessPriority()` returns null for a process that does not exist and `setProcessPriority()` returns false when `renice` fails (the first threw and the second returned true).
- 4.3.3 — `filterCommand()` calls `isSystemWindows()` on the late static class.
