# Util/TBaseBehavior

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TBaseBehavior`**

## Class Info
**Location:** `framework/Util/TBaseBehavior.php`
**Namespace:** `Prado\Util`
**Extends:** `TApplicationComponent`
**Implements:** [`IBaseBehavior`](IBaseBehavior.md)
**Since:** 4.3.0

## Overview
`TBaseBehavior` is the abstract base class shared by both [`TBehavior`](TBehavior.md) (per-instance) and [`TClassBehavior`](TClassBehavior.md) (class-wide). It provides:

- `Name`, `Enabled`, `HasOwner`, and `RetainDisabledHandlers` properties
- Event handler registration / de-registration via `events()` and `syncEventHandlers()`
- `RetainDisabledHandlers` control — whether to keep event handlers in the owner's event list when the behavior is disabled
- `eventsLog()` — caches `Closure` handlers across repeated attach/detach cycles and multiple owners
- `assertOwner()` / `assertWithoutOwner()` guards for property setters (@since 4.3.3)
- Cloning (`__clone()`) and serialization (`_getZappableSleepProps()`)

Uses `TPriorityPropertyTrait` so that priority is tracked when inserted into an owner's priority map of behaviors.

## Key Properties

| Property | Default | Description |
|----------|---------|-------------|
| `Name` | `null` | Behavior name as registered in the owner; cannot change while the behavior has an owner (`basebehavior_cannot_setname_with_owner`) |
| `Enabled` | `true` | When false, the behavior's event handlers are detached (unless retained) and `dy` calls skip it; accepts `'true'`/`'false'` strings |
| `HasOwner` | — | Read-only, whether the behavior is attached to an owner (@since 4.3.3); `hasOwner()` is the interface method |
| `RetainDisabledHandlers` | `false` | `true` = keep handlers attached when disabled; `null` (or `'null'`, `0`, `'0'`) = force detach; `false` = default logic |
| `StrictEvents` | `true` | Read-only (`getStrictEvents()`); override to return false so attaching a handler for an event the owner lacks is skipped (checked with `$component->hasEvent()`) instead of failing |

## Declaring Event Handlers

```php
class MyBehavior extends TBehavior
{
    public function events(): array
    {
        return [
            'OnSomeEvent' => 'handleSomeEvent',
        ];
    }

    public function handleSomeEvent($sender, $param): void
    {
        // react to the event
    }
}
```

Handlers declared in `events()` are automatically attached on `attach()` and detached on `detach()`.

## Key Methods

| Method | Description |
|--------|-------------|
| `init($config)` | Stub; override for complex behavior config |
| `attach($component)` / `detach($component)` | Synchronize / remove the `eventsLog()` handlers on the owner; subclasses call the parent |
| `events(): array` | Override to declare `['EventName' => 'handlerMethodName']` pairs (a method name, callable, Closure, or a list of them) |
| `eventsLog(): array` | Returns the cached merged event handlers (Closures and `TEventHandler`s are cached across re-attaches and owners) |
| `syncEventHandlers(?object $component = null, $attachOverride = 0)` | Attaches/detaches events based on enabled state, owner-behaviors state, and `RetainDisabledHandlers`; null syncs all owners; throws `basebehavior_sync_no_owner` / `basebehavior_sync_not_owner` |
| `static mergeHandlers(...$args): array` | Merges multiple `events()` arrays from parent classes; each argument's handlers of an event are appended after the earlier ones |
| `getAutoGlobalListen(): bool` | Returns `false` — behaviors do not auto-listen to global `fx*` events |
| `assertOwner(string $property, ?string $exceptionKey = null)` | Protected (@since 4.3.3); throws `TInvalidOperationException` (`behavior_requires_owner`, from `getOwnerExceptionKey()`) when there is no owner |
| `assertWithoutOwner(string $property, ?string $exceptionKey = null)` | Protected (@since 4.3.3); throws `TInvalidOperationException` (`behavior_property_unchangeable`, from `getWithoutOwnerExceptionKey()`) when there is an owner; used by setters that are frozen after attach |
| `getHandlersStatus()` / `setHandlersStatus()` | Abstract protected; `TBehavior` and `TClassBehavior` track per-owner attachment |

## RetainDisabledHandlers Semantics

| Value | Meaning |
|-------|---------|
| `false` | Default: attach when enabled+owner-behaviors-enabled, detach otherwise |
| `true` | Always keep handlers attached (even when behavior is disabled) |
| `null` | Always detach handlers (useful for behaviors that manage their own registration) |

## Cloning

`__clone()` resets `_name = null` and the cached `eventsLog` (so a clone's Closures and `TEventHandler`s are its own, not the original's), and then the parent. The cloned behavior starts detached.

## Serialization

`_getZappableSleepProps()` excludes `_name`, `_eventsLog`, and `_enabled`/`_retainDisabledHandlers` while they hold their defaults (`true` and `false`).

## Change Log

- 4.3.3 — `mergeHandlers()` appends each argument's handlers of an event; a list of handlers was merged by key, so a subclass's handlers for an event its parent also handled were dropped.
- 4.3.3 — Non-strict events check the owner for the event (the behavior was asked, so no handler attached).
- 4.3.3 — `RetainDisabledHandlers` is zapped from the serialized form when it is the default `false` (the null test never matched).
- 4.3.3 — `__clone()` resets the events log (a clone kept both sets of handlers).

## See Also

- [`TBehavior`](TBehavior.md) — per-instance stateful behavior
- [`TClassBehavior`](TClassBehavior.md) — class-wide stateless behavior
- [`IBaseBehavior`](IBaseBehavior.md) — interface contract
