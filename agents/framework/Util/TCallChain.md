# Util/TCallChain

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TCallChain`**

## Class Info
**Location:** `framework/Util/TCallChain.php`
**Namespace:** `Prado\Util`
**Extends:** [`TList`](../Collections/TList.md)
**Implements:** [`IDynamicMethods`](IDynamicMethods.md)
**Since:** 3.2.3

## Overview
AOP-style call chain for `dy*` dynamic events. When a [`TComponent`](../TComponent.md) raises a `dy*` event, `TComponent::__call()` creates a `TCallChain` populated with matching behavior methods, then calls the first one. Each behavior may call `$chain->dyMethodName(args)` to pass a (usually filtered) first argument to the next handler.

## How It Works

```
TComponent::someMethod():
    result = $this->dyValidate($value)
             ↓ via __call()
    TComponent builds TCallChain('dyValidate')
    adds [behavior1, 'dyValidate']
    adds [behavior2, 'dyValidate']
    calls $chain->call()

    → behavior1::dyValidate($value, $chain)
        optionally: return $chain->dyValidate($newValue)
        → behavior2::dyValidate($newValue, $chain)
            optionally: return $chain->dyValidate($newerValue)
            → (end of chain, returns last value)
```

## Key Methods

```php
$chain = new TCallChain('dyMethodName');
$chain->addCall($callable, $args);  // add a [behavior, method] callable with the original arguments
$chain->call(...$args);             // run the next handler(s) with $args substituted for the leading original arguments
```

`__dycall($method, $args)` (from [`IDynamicMethods`](IDynamicMethods.md)) catches the `dy*` call whose name matches the chain's method and routes it to `call()`; another name throws `TApplicationException` (`callchain_bad_dynamic_event`). With no handlers (or none left) the chain returns its first argument.

## Parameter Passing Rules

When `$chain->dyFoo($newVal)` is called from within a behavior:
- The new arguments **replace** the original arguments positionally.
- Extra original arguments (beyond what was provided to `$chain->dyFoo()`) are appended.
- For [`IClassBehavior`](IClassBehavior.md), the first original argument (the owner component) is **never replaced** — replacement starts from the second argument.
- `$chain` itself is **always appended** as the last argument for the next call.

## Usage in Behaviors

```php
// IBehavior (TBehavior subclass):
public function dyValidate($value, TCallChain $chain)
{
    if ($value < 0) {
        return 0;  // returns without continuing the chain; later handlers still run with the original arguments
    }
    return $chain->dyValidate($value * 2);  // pass modified value down
}

// IClassBehavior (TClassBehavior subclass):
public function dyValidate($owner, $value, TCallChain $chain)
//                          ^^^^^^ always first for class behaviors
{
    return $chain->dyValidate($value);
}
```

## Patterns & Gotchas

- **Return value** — the value of the `dy*` call is whatever the last handler returns; with no handlers it is the first argument.
- **Chain is not a short-circuit** — a handler that returns without calling `$chain` does not stop propagation: `call()` loops on and runs each remaining handler with the original arguments, so every behavior implementing the event runs. Skipping the continuation only breaks the filter pipeline (later handlers do not see the filtered value) and makes the last handler's result the return value.
- **`TCallChain` extends [`TList`](../Collections/TList.md)** — all standard list operations are available, but the chain is consumed (single-pass iterator).
- **[`IDynamicMethods`](IDynamicMethods.md) magic** — `__dycall()` on `TCallChain` catches `dy*` calls; do not confuse with regular method dispatch.
- **Not reusable** — a `TCallChain` instance is built fresh for each `dy*` event raise.
