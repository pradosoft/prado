# Util/TSignalParameter

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TSignalParameter`**

## Class Info
**Location:** `framework/Util/TSignalParameter.php`
**Namespace:** `Prado\Util`
**Extends:** [`TEventParameter`](../TEventParameter.md)
**Since:** 4.3.0

## Overview
`TSignalParameter` is the event parameter that [`TSignalsDispatcher`](./TSignalsDispatcher.md) passes to the `fxSignal*` global events. It carries the signal number, whether the signal exits the application, the exit code, the alarm time of a `SIGALRM`, and, as the event `Parameter`, the `siginfo` array from the signal handler. A handler can cancel or force the exit through `IsExiting`. The setters return `static`.

## Constructor

`__construct(int $signal = 0, bool $isExiting = false, int $exitCode = 0, mixed $parameter = null)`

`TSignalsDispatcher::__invoke()` creates it with `isExiting` true for the signals in `TSignalsDispatcher::EXIT_SIGNALS` and `exitCode` of `128 + signal`. The `$parameter` argument is the `siginfo` array (keys `errno`, `code`, `status`, `pid`, `uid`) when PHP provides it; the `getParameter*()` accessors read those keys and return null when absent. For `SIGCHLD`, `TSignalsDispatcher::delegateChild()` fills `pid`, `code` (1 exited, 2 killed, 3 killed with a core dump), and `status` (the exit status, or the terminating signal).

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `Signal` | `int` | The signal number being raised. |
| `IsExiting` | `bool` | Whether the signal handler should exit the process. |
| `ExitCode` | `int` | The exit code to use when exiting. |
| `AlarmTime` | `?int` | The time of the ring for a `SIGALRM`; set by `TSignalsDispatcher::ring()`. `getAlarmTime()` returns `null` until it is set. |
| `ParameterErrorNumber` | `?int` | `errno` of the siginfo, or `null` (read-only). |
| `ParameterCode` | `?int` | `code` of the siginfo, or `null` (read-only). |
| `ParameterStatus` | `?int` | `status` of the siginfo, or `null` (read-only). |
| `ParameterPID` | `?int` | `pid` of the siginfo, or `null` (read-only). |
| `ParameterUID` | `?int` | `uid` of the siginfo, or `null` (read-only). |

## See Also

- [`TEventParameter`](../TEventParameter.md) — parent class
- [`TSignalsDispatcher`](./TSignalsDispatcher.md) — creates it and raises the signal events
- [`TApplicationSignals`](./Behaviors/TApplicationSignals.md) — application behavior that handles the signals

## Change Log

- 4.3.3 — `getAlarmTime()` returns null before an alarm time is set; it threw an `Error`.
