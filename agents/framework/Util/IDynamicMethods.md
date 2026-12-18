# Util/IDynamicMethods

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`IDynamicMethods`**

## Class Info
**Location:** `framework/Util/IDynamicMethods.php`
**Namespace:** `Prado\Util`
**Since:** 3.2.3

## Overview
`IDynamicMethods` marks an object as capable of receiving undefined `dy*` dynamic events and `fx*` global events via the catch-all `__dycall($method, $args)` method. A [`TComponent`](../TComponent.md) that implements it also listens to all global events (it attaches `__dycall` to `TComponent::GLOBAL_RAISE_EVENT_LISTENER` when it listens).

[`TComponent`](../TComponent.md) checks for this interface when dispatching `dy*` calls. An enabled attached behavior that implements `IDynamicMethods` receives every `dy*` call through `__dycall()`, including those it does not declare; the component itself, when it implements the interface, receives undefined methods and events through `__dycall()` before `TComponent::__call()` raises the missing-method error.

[`TCallChain`](TCallChain.md) implements this interface so that `$chain->dyFoo(...)` syntax works — `__dycall` catches the call and routes it to `TCallChain::call()`.

## Interface Method

```php
public function __dycall($method, $args);
```

`$method` is the name of the dynamic method called (e.g., `'dyValidate'`). `$args` is the full argument list.

## Usage in TCallChain

```php
// When a behavior calls $chain->dyFoo($newVal),
// TCallChain::__dycall('dyFoo', [$newVal]) is invoked,
// which forwards to TCallChain::call($newVal).
```

## See Also

- [`TCallChain`](TCallChain.md) — implements this interface to enable the `$chain->dyFoo()` syntax
- [`TComponent`](../TComponent.md) — uses this interface when dispatching `dy*` events to behaviors
- [`IBaseBehavior`](IBaseBehavior.md) — behavior interface
