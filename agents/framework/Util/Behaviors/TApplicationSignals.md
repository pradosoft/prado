# Util/Behaviors/TApplicationSignals

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TApplicationSignals`**

## Class Info
**Location:** `framework/Util/Behaviors/TApplicationSignals.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
This behavior installs the [TSignalsDispatcher](../TSignalsDispatcher.md) for the application when PHP pcntl extension is available. It connects POSIX signals (SIGTERM, SIGINT, SIGHUP) to application lifecycle events. The signals dispatcher class can be customized via `setSignalsClass()`.

## Properties and Methods

The behavior extends [`TBehavior`](../TBehavior.md) and is attached to [`TApplication`](../../TApplication.md), usually through [`TBehaviorsModule`](../TBehaviorsModule.md) or [`TBehaviorParameterLoader`](./TBehaviorParameterLoader.md): `<behavior name="appSignals" AttachToClass="Prado\TApplication" class="Prado\Util\Behaviors\TApplicationSignals" PriorHandlerPriority="5" />`.

- `attachEventHandlers(TComponent $component): bool` - Installs the signals dispatcher singleton (`SignalsClass::singleton()`) when the behavior attaches
- `detachEventHandlers(TComponent $component): bool` - Detaches the singleton dispatcher (`SignalsClass::singleton(false)->detach()`)
- `getSignalsDispatcher(): ?object` - Gets the [TSignalsDispatcher](../TSignalsDispatcher.md) instance, or null when it is not installed
- `getSignalsClass(): ?string` / `setSignalsClass($value): static` - Gets/sets the dispatcher class (default `TSignalsDispatcher`; `''` resets to the default). The class must be a `TSignalsDispatcher` or subclass (`TInvalidDataValueException` `appsignals_not_a_dispatcher`) and cannot change once the behavior has an owner (`TInvalidOperationException` `appsignals_no_change`)
- `getAsyncSignals(): ?bool` / `setAsyncSignals($value): ?bool` - Gets/sets whether signal handlers run asynchronously (atomic interrupt) or synchronously (only in `TSignalsDispatcher::syncDispatch()`). Both return null when the pcntl extension (signals) is unavailable; `setAsyncSignals()` returns the prior state
- `getPriorHandlerPriority(): ?float` / `setPriorHandlerPriority($value): bool` - Gets/sets the priority at which handlers installed before the dispatcher are placed in the signal events (`''` is null)

## Change Log

- 4.3.3 — `getAsyncSignals()` and `setAsyncSignals()` return null without signals instead of throwing `TypeError`.

## See Also

- [TSignalsDispatcher](../TSignalsDispatcher.md)
- [TCaptureForkLog](./TCaptureForkLog.md)
