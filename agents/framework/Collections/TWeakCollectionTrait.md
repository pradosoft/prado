# Collections/TWeakCollectionTrait

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TWeakCollectionTrait`**

## Class Info
**Location:** `framework/Collections/TWeakCollectionTrait.php`
**Namespace:** `Prado\Collections`
**Since:** 4.3.0 (scrubbing and clear contracts: 4.3.3)

## Overview

Shared WeakMap bookkeeping for all weak collections. Tracks how many times each object is stored, detects GC events by comparing the live WeakMap count to the expected count (`$_weakCount`), and provides utilities for starting, stopping, resetting, and cloning the WeakMap.

## Internal State

| Field | Type | Description |
|---|---|---|
| `$_weakMap` | `?WeakMap` | The PHP 8 WeakMap tracking stored objects. `null` when not active. |
| `$_weakCount` | `int` | Number of distinct objects known to be in the collection. Compared against `$_weakMap->count()` to detect GC. |
| `$_scrubbing` | `bool` | Re-entrancy guard for `scrubWeakReferences()`. `true` while a scrub loop is executing. |
| `$_discardInvalid` | `?bool` | Whether dead entries are automatically removed. `null` = lazy-initialized. |
| `$_eventHandlerCount` | `int` | Number of `TEventHandler` items currently tracked; used to skip TEventHandler search passes when zero. |

## Protected Methods

```php
// WeakMap lifecycle:
protected function weakStart(): void        // create a new WeakMap
protected function weakRestart(): void      // replace with a fresh WeakMap and a zero count (clear all entries)
protected function weakClone(): void        // clone the WeakMap (call in __clone)
protected function weakStop(): void         // set WeakMap to null (disable tracking)

// Change detection:
protected function weakChanged(): bool      // true if WeakMap count != $_weakCount (GC occurred)
protected function weakResetCount(): void   // sync $_weakCount to current WeakMap count (call after scrub)

protected function weakMarkChanged(): void  // make the next weakChanged() report true (@since 4.3.3)

// Object registration:
protected function weakAdd(object $object): int     // increment count; adds to WeakMap. Returns new count.
protected function weakRemove(object $object): int  // decrement count; removes from WeakMap. Returns remaining count. An untracked object is a no-op.
protected function weakObjectCount(object $object): ?int  // instance count for one object
protected function weakCount(): ?int                // total distinct objects in WeakMap

// Re-entrancy guard (since 4.3.3):
protected function isScrubbing(): bool      // true while scrubWeakReferences() is executing
protected function setScrubbing(bool $value): void  // set/clear the re-entrancy guard

// Serialization:
protected function _weakZappableSleepProps(array &$exprops): void
// Appends to $exprops: $_weakMap, $_weakCount, $_scrubbing, $_eventHandlerCount (always excluded).
// Also excludes $_discardInvalid when null (lazy-init default).
```

## Usage Pattern

Implementing classes:

1. Call `weakStart()` when `DiscardInvalid` is set to `true`.
2. Call `weakAdd($object)` / `weakRemove($object)` (or the custom variants `weakCustomAdd` / `weakCustomRemove`) whenever an object is inserted or removed.
3. Before any read or write, call `scrubWeakReferences()` (implemented in the using class), which checks `isScrubbing()`, `getDiscardInvalid()`, and `weakChanged()` before proceeding.
4. After a scrub loop, call `weakResetCount()`.
5. In `__clone()`, call `weakClone()`. In `__wakeup()`, call `weakStart()` if `DiscardInvalid` is true.

## Scrubbing Contract (@since 4.3.3)

PHP's cyclic GC can fire destructors between any two opcodes. A destructor can reach the collection again (`TComponent::__destruct()` -> `unlisten()` -> `remove()`/`add()`), so `scrubWeakReferences()` must stay correct when its own backing store changes mid-loop. Every weak collection implements it with the same two passes:

1. **Identify.** `foreach` over the backing store (a copy-on-write snapshot) records each stale `WeakReference` by `spl_object_id` of the `WeakReference` object itself (its referent is gone, the reference object lives). `TWeakMap` keys the set by the stored entry object instead.
2. **Remove.** A second walk over the store's *current* state removes only entries whose reference is in the stale set, so live entries a destructor inserted during pass 1 survive. Counts (`_c`, `_eventHandlerCount`) are then recomputed from the live data.

`isScrubbing()` / `setScrubbing()` remain the outer guard that prevents a nested scrub-of-scrub; the write paths do not consult it.

`weakMarkChanged()` lets an entry whose object is already collected when it is added (no object to track) make the next `weakChanged()` true, so the next scrub removes it. `weakRemove()` of an object that is not tracked is a no-op, which happens when a destructor removes an entry while `setDiscardInvalid(true)` is registering existing entries.

## Clear Contract

`clear()` re-reads the backing store on every pass and ends with the collection empty, `_eventHandlerCount` at 0, and a fresh WeakMap. A removed `Closure` can hold the last reference to an object whose destructor removes or inserts entries during the clear; an exception thrown by such a destructor propagates from `clear()`.

## Serialization

`_weakZappableSleepProps()` excludes all WeakMap runtime state. WeakReferences do not survive serialization; weak collections effectively wake up empty with no tracked objects.

## See Also

- [TWeakList](./TWeakList.md) — Uses this trait
- [TWeakCallableCollection](./TWeakCallableCollection.md) — Uses this trait
- [TWeakMap](./TWeakMap.md) — Uses this trait
- [IWeakCollection](./IWeakCollection.md) — Marker interface for all weak collections

## Change Log

- 4.3.3 — Scrubbing is identity-based and re-entrancy safe: a destructor that inserts or removes entries during a scrub no longer corrupts the counts or raises "Undefined array key".
- 4.3.3 — `weakRestart()` resets the tracked count; `weakRemove()` ignores an untracked object.
