# Util/Behaviors/TCaptureForkLog

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TCaptureForkLog`**

## Class Info
**Location:** `framework/Util/Behaviors/TCaptureForkLog.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TCaptureForkLog` sends the logs of a forked child process to its parent process. [`TProcessHelper::fork()`](../Helpers/TProcessHelper.md) raises the global events `fxPrepareForFork` before the fork and `fxRestoreAfterFork` after it:

- `fxPrepareForFork` → `generateConnection()` creates a socket pair (`AF_UNIX`, or `AF_INET` on Windows) and names a spool file in the system temp directory.
- `fxRestoreAfterFork` → `configureForChildLogs()` gives the parent end to the parent and the child end to the child. A failed fork (`pid === -1`) shuts the pair down.

The parent receives the child logs on `TLogger::onCollectLogs` through `collectLogsFromChildren()`. The child deletes the logs it inherited, replaces the `TLogger::onFlushLogs` handlers with `sendLogsToParent()`, and `onFlushLogs` raises `onCollectLogs` first, so a child sends the logs of its own children together with its own.

| Collection | Child sends | Parent receives |
|---|---|---|
| Not final | its unlogged logs | the messages already sent; a partial message stays buffered for the next call |
| Final | its last logs, then closes the connection | waits for the final message (or a closed connection) of every child |

Capturing requires the `sockets` extension; without it `generateConnection()` creates nothing and child logs are not captured. Attach the behavior to `TApplication` (`TProcessHelper::fork(true)` attaches it, by name `BEHAVIOR_NAME`):

```xml
<behavior name="captureforklog" AttachToClass="Prado\TApplication" class="Prado\Util\Behaviors\TCaptureForkLog" />
```

## Wire Format

Each message is a 4-byte big-endian header followed by the `serialize()`d logs. The header's low 31 bits are the payload length and the high bit (`0x80000000`) flags the child's final message. An empty log sends a zero-length payload. A zero-byte read or a read error also counts as a final message.

A child never blocks on its parent (a parent waiting in `pcntl_waitpid()` could otherwise deadlock). The child writes non-blocking; the bytes the socket buffer does not take, and every later message, are appended to the spool file (created exclusively, mode 0600) and the parent reads and deletes the spool file when the connection closes. Only if the spool file cannot be written does the child wait on the parent with `writeToParent()`. If the parent has closed its end, the child drops its logs and releases the connection.

## Properties and Methods

Extends [`TBehavior`](../TBehavior.md). Constant `BEHAVIOR_NAME = 'captureforklog'`.

- `events()` - `[TProcessHelper::FX_PREPARE_FOR_FORK => 'generateConnection', TProcessHelper::FX_RESTORE_AFTER_FORK => 'configureForChildLogs']`
- `getPriority(): ?float` - Returns -10 when no priority is set
- `dyAttachBehavior($name, $behavior, TCallChain $chain)` - Singleton enforcement: another `TCaptureForkLog` added to the owner is detached
- `generateConnection(mixed $sender, mixed $param)` - Creates the socket pair and spool file name before the fork
- `configureForChildLogs(mixed $sender, mixed $data)` - Routes the parent and child ends after the fork, using `$data['pid']`
- `collectLogsFromChildren(mixed $sender, mixed $final)` - `TLogger::onCollectLogs` handler; calls `receiveLogsFromChildren(null, (bool) $final)` (@since 4.3.3)
- `receiveLogsFromChildren(?int $pid = null, bool $wait = true)` - Receives and merges child logs into the application logger, for one child or all; a signal that interrupts the wait retries it
- `sendLogsToParent($logger, $final)` - Child-side `onFlushLogs` handler that sends the unlogged logs; a final call closes the connection and spool file
- Protected helpers (@since 4.3.3): `extractChildLogs()` (moves complete messages out of a child's receive buffer), `closeChildConnection()` (shuts the socket and reads the spool file), `spoolLogs()`, `writeToParent()`

## Change Log

- 4.3.3 — `onCollectLogs` handler no longer raises `TypeError` (the handler received the `final` flag, not a pid).
- 4.3.3 — Grandchild logs are collected; messages are framed across partial reads; signal-interrupted waits retry; a closed connection is final; a child no longer blocks on, or deadlocks with, its parent (spool file).
- 4.3.3 — A second instance attached to the owner is detached instead of leaving the call chain at a detached behavior.

## See Also

- [TForkable](./TForkable.md)
- [TProcessHelper](../Helpers/TProcessHelper.md)
- [TApplicationSignals](./TApplicationSignals.md)
