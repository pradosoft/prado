# IO/IResource

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`IResource`**

## Class Info
**Location:** `framework/IO/IResource.php`
**Namespace:** `Prado\IO`
**Type:** Interface
**Since:** 4.3.3

## Overview
The common contract of an object that owns a PHP resource handle: the handle lifecycle and metadata, independent of whether the resource can be read or written. [`TResource`](./TResource.md) implements it, and [`TStream`](./TStream.md) builds the PSR-7 byte stream on top. Other handle owners (a `proc_open()` process, a listening socket) are meant to implement it too; none ships in 4.3.3.

## Methods

| Method | Description |
|---|---|
| `getResource(): mixed` | The raw PHP resource handle, or null when not open. |
| `detach(): mixed` | Severs the handle without closing it and gives up ownership, so the destructor does not close it. Returns the handle, or null when there was none. |
| `closeStream(): ?bool` | Releases the handle. A borrowed (non-owned) handle, such as `STDIN`/`STDOUT`/`STDERR`, is not closed. Returns the close result, or null when nothing was open. |
| `isOpen(): bool` | Whether a live resource handle is held. |
| `getMetadata(?string $key = null): mixed` | The `stream_get_meta_data()` array, one key of it, or null. |

## See Also
- [TResource](./TResource.md) - Abstract implementation
- [TStream](./TStream.md) - PSR-7 stream
