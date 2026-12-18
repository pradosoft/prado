# Util/TClassBehaviorEventParameter

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TClassBehaviorEventParameter`**

## Class Info
**Location:** `framework/Util/TClassBehaviorEventParameter.php`
**Namespace:** `Prado\Util`
**Extends:** [`TEventParameter`](../TEventParameter.md)
**Since:** 3.2.3

## Overview
`TClassBehaviorEventParameter` carries the parameters for class-level behavior attachment and detachment events. It is the event parameter passed with the `fxAttachClassBehavior` and `fxDetachClassBehavior` global events: every live object that is an instance of `Class` (`isa()`) attaches (a clone of an `IBehavior`) or detaches the behavior `Name` at `Priority`. `TComponent::attachClassBehavior()` also stores the parameter in its per-class registry, so objects created later receive the class behaviors as they are constructed.

## Constructor

`__construct($class, $name, $behavior, $priority)`

All four values are stored and exposed through read-only getters; `TComponent` is the only creator.

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `Class` | `string` | The class (or parent class or interface) that receives or loses the behavior. |
| `Name` | `null\|numeric\|string` | The name under which the behavior is registered; empty or numeric for an unnamed behavior. |
| `Behavior` | `object` | The behavior to implement: the `IClassBehavior` instance for a class behavior, otherwise the behavior as given to `attachClassBehavior()` (an object, class name, or configuration array). |
| `Priority` | `numeric` | The priority of the behavior. |

## See Also

- [`TEventParameter`](../TEventParameter.md) — parent class
- [`TComponent`](../TComponent.md) — `attachClassBehavior()`, `detachClassBehavior()`, and the `fxAttachClassBehavior` / `fxDetachClassBehavior` handlers
- [`IClassBehavior`](./IClassBehavior.md) — behaviors shared by every instance of a class
