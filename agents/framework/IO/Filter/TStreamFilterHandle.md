# IO/Filter/TStreamFilterHandle

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Filter](./INDEX.md) / **`TStreamFilterHandle`**

## Class Info
**Location:** `framework/IO/Filter/TStreamFilterHandle.php`
**Namespace:** `Prado\IO\Filter`
**Extends:** [`Prado\TComponent`](../../TComponent.md)
**Since:** 4.3.3

## Overview
Wraps the resource that `stream_filter_append()`/`stream_filter_prepend()` return, so a caller removes the filter through the handle instead of holding the raw resource. A handle from [`TStream::appendFilter()`/`prependFilter()`](../TStream.md) carries its owning stream; one from the static [`TStreamFilter::append()`/`prepend()`](./TStreamFilter.md) on a raw resource has no owner.

`new TStreamFilterHandle(mixed $filter, string $name, ?TStream $ownerStream = null)`.

## Methods

| Method | Description |
|---|---|
| `getResource(): mixed` | The raw filter resource, or null once removed. |
| `getName(): string` | The name the filter was attached under. |
| `getStream(): ?TStream` | The owning stream, or null. |
| `isActive(): bool` | Whether the resource is live. |
| `remove(): bool` | With an owner, calls `TStream::removeFilter($this)`, which detaches and untracks. Without one, calls `stream_filter_remove()` itself. The handle becomes inactive; a second call returns false. PHP keeps a filter whose final flush fails: the handle stays active and this returns false. |
| `markRemoved()` | Clears the filter reference after the owning stream has detached it (called by `TStream::removeFilter()`). |

Protected raw accessors: `setFilterDirect()`, `getOwnerStreamDirect()`, `setOwnerStreamDirect()`.
