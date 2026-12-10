# IO/Socket/TSocketReactor

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Socket](./INDEX.md) / **`TSocketReactor`**

## Class Info
**Location:** `framework/IO/Socket/TSocketReactor.php`
**Namespace:** `Prado\IO\Socket`
**Extends:** `Prado\TComponent`
**Implements:** [`ITickableEventLoop`](../Async/ITickableEventLoop.md) (so [`IEventLoop`](../Async/IEventLoop.md))
**Uses:** [`TMonotonicClockAwareTrait`](../../Util/Clock/TMonotonicClockAwareTrait.md)
**Since:** 4.4.0

## Overview
A single-threaded event loop over one `TSocketServer::select()` that needs no extension beyond PHP's streams. It is the dependency-free fallback to [`TRevoltEventLoop`](../Async/TRevoltEventLoop.md) and the loop whose `tick()` a test drives one iteration at a time.

## Tick

`tick(?float $timeout)`:
1. `pruneClosed()` cancels stream callbacks whose resource closed and forgets their sources.
2. `runDeferred()` runs the callbacks deferred before this tick (a defer made by one of them runs next tick; a throwing one leaves the rest queued).
3. An empty loop returns 0 on a null timeout.
4. `pcntl_signal_dispatch()` when pcntl is loaded, so handlers installed in sync mode (the `TSignalsDispatcher`) run during a tick.
5. `select()` over the enabled stream callbacks plus the self-pipe reader, for the smaller of the timeout and the nearest enabled timer (0 when deferred callbacks or caught signals wait).
6. Drains the self-pipe, runs the caught signals' callbacks, the due timers in deadline order, then the ready streams (readable, writable, except).
7. A refused `select()` (see FD_SETSIZE) reports its `TSocketException` last.

`run()` ticks until `stop()` or `isEmpty()`; a `run()` from a callback nests and `stop()` ends the innermost. `isRunning()` is true inside any run.

## Callback table

| Field | Meaning |
|---|---|
| `type` | `TYPE_DEFER`, `TYPE_DELAY`, `TYPE_REPEAT`, `TYPE_READABLE`, `TYPE_WRITABLE`, `TYPE_EXCEPT`, `TYPE_SIGNAL` |
| `callback` | the closure, called `(string $id)`, `(string $id, mixed $stream)`, or `(string $id, int $signal)` |
| `enabled` | `enable()`/`disable()`; a disabled callback does not run or keep `run()` alive |
| `stream` | the resource or `IResource` as registered |
| `delay` / `when` | the timer interval and its next deadline on the time base |
| `signal` | the signal number |

Identifiers are decimal strings from one counter. `cancel()` of an unknown id is a no-op; `enable()`/`disable()` of one throws `TInvalidDataValueException('eventloop_callback_invalid')`.

## Time base
`now()` reads `getMonotonicClock()->seconds()`, a `TMonotonicClock` over `hrtime()` by default. The reactor reads no wall clock, so a wall-clock step (NTP, a manual change, a resumed VM) does not move a timer. `setMonotonicClock()` re-bases pending timers so each keeps its remaining delay. A test sets a `TMonotonicClock` subclass whose `hrtime()` it advances, then calls `tick(0)` to fire the due timers deterministically.

## Source API (sugar over the callbacks)

| Method | Description |
|---|---|
| `register(IResource $source, ?callable $onReadable, ?callable $onWritable, ?callable $onExcept)` | Up to three callbacks on one source; re-registering replaces them. The writable callback starts disabled. |
| `unregister(IResource)` | Cancels the source's callbacks. |
| `isRegistered(IResource)` / `getSourceCount()` | Sources registered through `register()` only. |
| `wantWrite(IResource, bool $want = true)` | Enables or disables the source's writable callback. |
| `registerServer(TSocketServer, callable $onData)` | Accepts each pending connection non-blocking and registers it with `$onData` as its readable callback. |
| `onExcept(mixed $stream, callable)` | Out-of-band readiness, reactor only. |

## FD_SETSIZE

`stream_select()` refuses the whole call, with a warning and `false`, when any stream has a descriptor of `FD_SETSIZE` (1,024) or higher. `TSocketServer::select()` captures the warning with a scoped `set_error_handler()`: `Unable to select [EINTR]` returns `false` (a signal), anything else throws `TSocketException('socketserver_select_failed')` with the warning and the errno it names (0 for the FD_SETSIZE refusal).

| Where | A refused stream |
|---|---|
| `onReadable()`, `onWritable()`, `onExcept()`, so `register()` | `ensureSelectable()` probes the stream alone with a zero-timeout `select()`; the `TSocketException` leaves the call and nothing is added. A closed stream and one `select()` cannot represent (`php://memory`, a `ValueError` alone) pass. |
| `registerServer()` accept callback | closes the connection and rethrows, so the `ErrorHandler` gets it; the listener keeps accepting. |
| `tick()` | `disableRefusedStreams()` probes each enabled stream callback and disables the refused ones; the sets are empty, signals and timers run, then `report()` sends the exception to the `ErrorHandler` or throws it. The next tick serves the others. |

- Descriptor numbers count every open file of the process (logs, database connections, other components).
- The self-pipe opens on the first tick. A reactor first ticked after the process holds 1,024 descriptors has every wait refused, and no stream callback to disable.
- `select()` is a protected seam over `TSocketServer::select()`; a test subclass refuses chosen streams without 1,024 descriptors.
- Cost: one zero-timeout `select()` per stream callback added, and a `set_error_handler()` pair per `select()`.

## Signals
`onSignal()` installs the reactor's `pcntl_signal()` handler for the signal, remembering the prior handler (`pcntl_signal_get_handler()`), and restores it when the last callback for that signal is cancelled or the reactor is destroyed. The handler holds the reactor through a `WeakReference`, so it does not keep the reactor alive. The handler marks the signal pending and wakes the self-pipe; the callbacks run from `tick()`. Without pcntl `onSignal()` throws `TNotSupportedException('eventloop_signals_unsupported')`. While the reactor watches a signal, `TSignalsDispatcher` does not receive it.

A static per-signal chain records each reactor's handler and the handler it replaced, so reactors release one signal in any order and the handler in place before the first returns after the last:

| Released reactor's handler | Result |
|---|---|
| installed | the handler it replaced is installed again |
| replaced by a later reactor's | that reactor takes over the handler it replaced; the installed handler stays |
| replaced by other code | the installed handler stays |
| none (a clone) | nothing changes |

## Self-pipe
A `TSocketStream::pair()` created on the first tick. The reader joins every `select()`; `wake()` writes a byte only while `select()` is in progress (`_selecting`), which happens from a signal handler calling `defer()`, `enable()`, a timer registration, or `stop()`. A failed write means a wake is already pending.

## Suspension
`suspension()` returns a [`TLoopSuspension`](../Async/TLoopSuspension.md) per fiber (`WeakMap` for workers, one object for main).

## Gotchas
- Callbacks run on the fiber that ticks; a worker fiber resumed from a deferred callback runs inside that callback.
- A stream above `FD_SETSIZE` throws `TSocketException` from `register()` and the `on*()` stream methods. A server with more connections uses `TRevoltEventLoop` with the ev, event, or uv extension.
- `register()` callbacks receive `(string $id, IResource $source)`; a `fn () =>` closure ignores both.
- `pruneClosed()` is per tick: a resource closed inside a callback is cancelled on the next tick, and `TSocketServer::select()` skips closed resources meanwhile.
- No fiber switch inside `__destruct`; it only closes the self-pipe and restores signal handlers.
