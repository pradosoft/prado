# Collections/TWeakList

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TWeakList`**

## Class Info
**Location:** `framework/Collections/TWeakList.php`
**Namespace:** `Prado\Collections`
**Since:** 4.3.0

## Overview

TWeakList is an integer-indexed collection that stores object values as `WeakReference` so the list does not prevent garbage collection. Non-objects, scalars, `Closure`, and `IWeakRetainable` objects are stored directly. Arrays are traversed recursively and any nested objects are also weakened.

## Inheritance & Interfaces

Extends [TList](./TList.md). Implements [IWeakCollection](./IWeakCollection.md) and [ICollectionFilter](./ICollectionFilter.md). Uses [TWeakCollectionTrait](./TWeakCollectionTrait.md).

## Storage Rules

| Item type | Stored as |
|---|---|
| Scalar / null | Directly |
| `Closure` | Directly (strongly retained) |
| `IWeakRetainable` / `TEventHandler` | Directly; inner callable object tracked in WeakMap (a `TEventHandler` without a handler object is counted, not tracked; one whose object is already collected marks the WeakMap changed so the next scrub drops it) |
| Any other object | `WeakReference::create($object)` |
| Explicit `WeakReference` | Tracks its referent, whatever its type; a referent already collected marks the WeakMap changed |
| Array | Recursively weakened (nested objects become WeakReferences) |
| `Traversable` + `ArrayAccess` container | Weakened as a copy (`clone`), so the caller's container keeps its objects; not tracked in the WeakMap. `filterItemForOutput()` likewise resolves a copy, so the stored container keeps its WeakReferences |

## DiscardInvalid Mode

Controlled by `DiscardInvalid` (default = opposite of `ReadOnly`):

- **`true`** (default for mutable lists): dead WeakReferences are removed on detection, shrinking the list.
- **`false`** (default for read-only lists): dead entries remain; GC'd objects are returned as `null`.

Once set externally, `DiscardInvalid` is locked — only the object itself may change it again.

## Constructor

```php
new TWeakList(
    array|\Iterator|null $data = null,
    ?bool $readOnly        = null,
    ?bool $discardInvalid  = null   // null = opposite of $readOnly
)
```

## ICollectionFilter Methods

```php
public static function filterItemForInput(mixed &$item): void
// Recursively wraps objects (except Closure, IWeakRetainable) in WeakReference.
// Works on plain items, arrays, and Traversable+ArrayAccess containers.

public static function filterItemForOutput(mixed &$item): void
// Recursively resolves WeakReferences back to the original object (null if GC'd).
// A TEventHandler with no live inner handler resolves to null.
```

## Key TList Overrides

```php
public function getDiscardInvalid(): bool
public function setDiscardInvalid(?bool $value): void   // locked after first external set

// Called automatically before reads/writes when DiscardInvalid is true and
// the WeakMap reports a change (weakChanged()):
protected function scrubWeakReferences(): void
```

`scrubWeakReferences()` follows the two-pass identify-then-remove contract of [TWeakCollectionTrait](./TWeakCollectionTrait.md): it records the stale `WeakReference` objects, splices exactly those entries out of the current `$_d`, recomputes `$_c` and `$_eventHandlerCount`, and calls `weakResetCount()`. `isScrubbing()` guards against a nested scrub.

## WeakMap Bookkeeping

`weakCustomAdd(object $object)` and `weakCustomRemove(object $object)` proxy to the trait's `weakAdd()`/`weakRemove()` and mirror each other. For `TEventHandler` items the inner handler object (not the wrapper) is tracked; `$_eventHandlerCount` is incremented/decremented accordingly. A stored `WeakReference` is resolved to its referent (a collected one is already out of the WeakMap).

Every insert path (`add()`, `insertAt()`, `insertBefore()`/`insertAfter()`, `copyFrom()`, `mergeWith()`, `offsetSet()`) goes through `internalInsertAt()` (protected, @since 4.3.3): weaken, `parent::insertAt()`, then track. A failed insert (read-only list, bad index) leaves the WeakMap and the event handler count unchanged. `removeAt()` removes first and then untracks the removed stored item, so the bookkeeping matches what was stored.

## clear()

`clear()` returns at once when the list is empty (invalid entries are scrubbed first, so a read-only list holding only dead entries clears without error). Otherwise it removes the last item until `$_c` is 0 (re-reading the count each pass, since a destructor of a removed item can remove or insert entries), then resets `$_eventHandlerCount` to 0 and restarts the WeakMap.

## TEventHandler Search Semantics

- Searching for a `TEventHandler` instance finds only that exact object.
- Searching for a plain callable finds direct callables **and** any `TEventHandler` wrapping that callable (two-pass search when `$_eventHandlerCount > 0`).

## Serialization

WeakReferences cannot be serialized. On `__sleep()` the data array is excluded. On `__wakeup()`, the WeakMap is re-initialized (if `DiscardInvalid` is true) from an empty state. `__clone()` clones the WeakMap via `weakClone()`.

## Patterns & Gotchas

- **Array items** — Objects nested inside array items are also weakened. If a nested object is GC'd, `filterItemForOutput` returns `null` for that nested position; the enclosing array item itself remains in the list.
- **Closures survive GC** — A `Closure` stored in TWeakList is strongly retained; the list is the owning reference.
- **Count/index stability** — In `DiscardInvalid = true` mode, positions shift when entries are purged. Do not cache indices across potential GC points.

## See Also

- [TList](./TList.md) — Base list class
- [IWeakCollection](./IWeakCollection.md) — Marker interface for weak collections
- [IWeakRetainable](./IWeakRetainable.md) — Objects stored directly (not weakened)
- [ICollectionFilter](./ICollectionFilter.md) — Input/output item conversion contract
- [TWeakCollectionTrait](./TWeakCollectionTrait.md) — WeakMap bookkeeping
- [TWeakCallableCollection](./TWeakCallableCollection.md) — Priority-list variant for callables
- [TWeakMap](./TWeakMap.md) — Map variant with weak values

## Change Log

- 4.3.3 — Scrubbing is identity-based and re-entrancy safe (see the trait).
- 4.3.3 — A failed insert no longer leaves a tracked object in the WeakMap; `clear()` resets the event handler count and survives destructors that mutate the list.
- 4.3.3 — A `Traversable` `ArrayAccess` container is weakened and resolved as a copy; the caller's container is no longer modified.
