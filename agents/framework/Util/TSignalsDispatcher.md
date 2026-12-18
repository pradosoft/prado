# Util/TSignalsDispatcher

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TSignalsDispatcher`**

## Class Info
**Location:** `framework/Util/TSignalsDispatcher.php`
**Namespace:** `Prado\Util`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** [`ISingleton`](../ISingleton.md)
**Uses trait:** [`TPriorityPropertyTrait`](../Collections/TPriorityPropertyTrait.md)
**Since:** 4.3.0

## Overview
`TSignalsDispatcher` turns POSIX process signals into PRADO global (`fx`) events, so application code and behaviors react to `SIGTERM`, `SIGINT`, `SIGCHLD`, `SIGALRM`, and the others without calling `pcntl_signal()`. It also manages a time queue of alarm callbacks on `SIGALRM`, and per-PID handlers for `SIGCHLD`. Signal functions need the `pcntl` extension; without it, `hasSignals()` is false, the class still loads (the `SIG*` constants are defined as POSIX stubs), and the signal methods return null. [`TApplicationSignals`](./Behaviors/TApplicationSignals.md) is the usual way to use it in an application; [`TProcessHelper`](./Helpers/TProcessHelper.md) supplies the process checks.

## Singleton and Attachment

```php
$dispatcher = TSignalsDispatcher::singleton();       // creates and attaches, null without pcntl
$dispatcher = TSignalsDispatcher::singleton(false);  // existing instance or null
```

`new TSignalsDispatcher()` calls `attach()`. The first instance becomes the singleton even without `pcntl` (it can then track child PIDs); a later `attach()` returns false.

| Method | Description |
|--------|-------------|
| `attach(): bool` | Sets the singleton, turns async signals on (once), and, for each signal of `SIGNAL_MAP`, saves the prior handler and installs the dispatcher as `pcntl_signal` handler. A prior callable handler is wrapped and attached to the signal's event at `PriorHandlerPriority`, so the application handlers run first or last as the priority says. `SIGALRM` is routed to `ring()` and a pending alarm is adopted into the time queue; `SIGCHLD` is routed to `delegateChild()`. |
| `detach(): bool` | For the singleton only: restores the prior handlers and the prior async mode, and clears the alarms and PID handlers. |
| `__invoke(int $signal, $signalInfo = null)` | The installed handler. Raises the signal's event with a [`TSignalParameter`](./TSignalParameter.md) (`IsExiting` true for `EXIT_SIGNALS`, exit code `128 + signal`) and throws `TExitException` with that code when the parameter is exiting afterward. |

## Signals and Events

`SIGNAL_MAP` maps each signal to its event constant:

| Signal | Constant (value) | Exits by default |
|--------|------------------|------------------|
| `SIGALRM` | `FX_SIGNAL_ALARM` (`fxSignalAlarm`) | no; handled by `ring()` |
| `SIGHUP` | `FX_SIGNAL_HANG_UP` (`fxSignalHangUp`) | yes |
| `SIGINT` | `FX_SIGNAL_INTERRUPT` (`fxSignalInterrupt`) | yes |
| `SIGQUIT` | `FX_SIGNAL_QUIT` (`fxSignalQuit`) | yes |
| `SIGTRAP` | `FX_SIGNAL_TRAP` (`fxSignalTrap`) | no |
| `SIGABRT` | `FX_SIGNAL_ABORT` (`fxSignalAbort`) | yes |
| `SIGUSR1`, `SIGUSR2` | `FX_SIGNAL_USER1`, `FX_SIGNAL_USER2` | no |
| `SIGTERM` | `FX_SIGNAL_TERMINATE` (`fxSignalTerminate`) | yes |
| `SIGCHLD` | `FX_SIGNAL_CHILD` (`fxSignalChild`) | no; handled by `delegateChild()` |
| `SIGCONT` | `FX_SIGNAL_CONTINUE` | no |
| `SIGTSTP` | `FX_SIGNAL_TERMINAL_STOP` | no |
| `SIGTTIN`, `SIGTTOU` | `FX_SIGNAL_BACKGROUND_READ`, `FX_SIGNAL_BACKGROUND_WRITE` | no |
| `SIGURG` | `FX_SIGNAL_URGENT` | no |

`EXIT_SIGNALS` (`[signal => true]`) also lists `SIGBUS`, `SIGFPE`, `SIGILL`, `SIGPIPE`, `SIGSEGV`, and `SIGSYS`, which the dispatcher does not map. A handler cancels the exit with `$param->setIsExiting(false)`.

`hasEvent()`, `hasEventHandler()`, `getEventHandlers()`, and `raiseEvent()` accept the integer signal as the event name, and the name `pid:<n>` for the handlers of a child PID (`signalsdispatcher_bad_pid` for a non-numeric PID). `getSignalFromEvent(string $event): ?int` maps back.

## Alarms (`SIGALRM`)

```php
TSignalsDispatcher::alarm(int $seconds = 0, mixed $callback = null): ?int
TSignalsDispatcher::disarm(mixed $alarmTime = null, mixed $callback = null): ?int
```

- `alarm($seconds > 0, $callback)` queues the callback (default `NULL_ALARM`, which only raises `fxSignalAlarm`) for `time() + $seconds`, creates the singleton, moves `pcntl_alarm()` to the earliest time, and returns that absolute time. `alarm()` without arguments returns the next alarm time. It returns null without `pcntl`.
- `disarm()` removes one callback (the argument order of time and callback can be swapped) from the given or any time and returns the time it was found at, or null. The empty time slot is removed, and `pcntl_alarm()` is re-armed for the next time, at least one second ahead (`pcntl_alarm(0)` would cancel it), or cancelled when none remain.
- `ring($sender, $signalParam)` runs on `fxSignalAlarm`: it calls every callback due at or before now with `AlarmTime` set on the parameter, repeats while time advances, then arms the next alarm.

## Child Processes (`SIGCHLD`)

```php
$dispatcher->attachPidHandler(int $pid, $handler, $priority = null, bool $validate = false): bool
$dispatcher->detachPidHandler(int $pid, $handler, $priority = false): bool   // false when absent
$dispatcher->hasPidHandler(int $pid): bool
$dispatcher->getPidHandlers(int $pid, bool $validate = false): ?TWeakCallableCollection
$dispatcher->clearPidHandlers(int $pid): bool
```

`delegateChild()` runs on `fxSignalChild`. When the parameter has no PID, it reaps one child with `pcntl_waitpid(-1, WNOHANG)` and fills the parameter: `pid`, `code` (1 when the child exited, else 2 for killed) and `status` (the exit status, or the terminating signal). It then calls the handlers registered for that PID and, when `code` is 1, 2, or 3 (3: killed with a core dump), removes them. Handlers are held in a [`TWeakCallableCollection`](../Collections/TWeakCallableCollection.md), so register them before `fork()` to avoid missing a fast exit. `detachPidHandler()` drops the PID's collection when it becomes empty.

## Async Mode and Prior Handlers

| Method | Description |
|--------|-------------|
| `static getAsyncSignals(): ?bool` / `setAsyncSignals(bool): ?bool` | Reads and sets `pcntl_async_signals()`; the setter returns the prior value, and dispatches pending signals when it turns async on. `attach()` sets async on. |
| `static syncDispatch(): ?bool` | `pcntl_signal_dispatch()`, needed in synchronous mode. |
| `static getPriorHandlerPriority(): ?float` / `setPriorHandlerPriority(?float)` | Event priority of the wrapped prior handlers; the setter throws `TInvalidOperationException` `signalsdispatcher_no_change` once attached. |
| `static getPriorHandler(int $signal, bool $original = false)` | The wrapped (default) or original prior handler of a signal. |
| `static hasSignals(): bool` | `function_exists('pcntl_signal')`. |

## Usage

```php
TSignalsDispatcher::singleton();
Prado::getApplication()->attachEventHandler(TSignalsDispatcher::FX_SIGNAL_TERMINATE, function ($sender, TSignalParameter $param) {
    // flush queues, close connections; the dispatcher then throws TExitException
});
TSignalsDispatcher::alarm(30, fn ($sender, $param) => Prado::log('timer'));
```

## Gotchas

- Alarms are whole seconds and use the one process timer (`pcntl_alarm`); an alarm set outside the dispatcher is adopted at `attach()`, and `detach()` cancels the timer.
- The PID handlers, alarms, and prior handlers are static, so they are shared by all instances.

## Change Log

- 4.3.3 — `disarm()` without an attached dispatcher returns null, and it keeps the other callbacks of an alarm time (#1587).
- 4.3.3 — `disarm()` re-arms the next alarm for at least one second; `min()` instead of `max()` armed an overdue alarm for zero (cancelled).
- 4.3.3 — `delegateChild()` fills `code` and the decoded `status` of a reaped child, and clears the PID handlers on a core dump; the raw `waitpid` status was stored with no code, so an ended child's handlers were never cleared (#1587).
- 4.3.3 — `detachPidHandler()` returns false for a missing handler instead of swallowing every exception.
