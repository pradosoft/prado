# Util/IInstanceCheck

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`IInstanceCheck`**

## Class Info
**Location:** `framework/Util/IInstanceCheck.php`
**Namespace:** `Prado\Util`
**Since:** 3.2.3

## Overview
`IInstanceCheck` allows an object to control its own `instanceof` result when checked via [`TComponent::isa()`](../TComponent.md). This is important for behaviors that want to present themselves as a different type — for example, a proxy behavior that should appear to be an instance of the proxied class.

`TComponent::isa()` calls `isinstanceof($class, $this)` on each attached behavior that implements the interface, so `$instance` is the owner; a class behavior can use it to make per-owner decisions.

## Interface Method

```php
public function isinstanceof($class, $instance = null);   // ?bool result
```

- Returns `true` — treat as an instance of `$class`
- Returns `false` or `null` — no positive answer; `isa()` falls through to the default `instanceof` logic and the other behaviors

## See Also

- [`TComponent::isa()`](../TComponent.md) — calls `isinstanceof()` when the object implements this interface
- [`IBaseBehavior`](IBaseBehavior.md)
