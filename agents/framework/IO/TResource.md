# IO/TResource

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TResource`**

## Class Info
**Location:** `framework/IO/TResource.php`
**Namespace:** `Prado\IO`
**Extends:** [`Prado\TComponent`](../TComponent.md)
**Implements:** [`IResource`](./IResource.md)
**Abstract:** yes
**Since:** 4.3.3

## Overview
The base of the IO layer: one PHP resource handle (from `fopen()`, `popen()`, `proc_open()`, `stream_socket_client()`) and the operations that apply to any handle regardless of reading or writing: attach/detach/close, ownership, metadata, blocking and timeout, chunk and buffer sizes, advisory locking, `fstat()`, and locality/TTY probes. Reading and writing live one layer up in [`TStream`](./TStream.md). A handle that is not a byte stream (a `proc_open()` process) extends `TResource` directly.

## Ownership
- An *owning* object closes its handle on `closeStream()` and on destruction. A borrowed handle (including `STDIN`/`STDOUT`/`STDERR`) sets `OwnsResource` false and is never closed; `closeStream()` still drops the reference and raises the close events.
- `new TResource($resource)` and `attachResource($resource, $owns = true)` own by default. `attachResource()` first closes a different handle already held (when owned), so a re-attach never leaks.
- `__clone()` yields a non-owning view of the same handle (a resource cannot be duplicated).
- `detach()` clears the handle, ownership, and process flag, raises `onDetach`, and returns the handle.

## Properties and Methods

| Member | Description |
|---|---|
| `__construct(mixed $resource = null)` | Adopts an open resource, or creates a closed instance. Throws `TInvalidDataTypeException` (`resource_not_a_resource`) for a non-resource, non-null value. |
| `attachResource(mixed $resource, bool $owns = true)` | Adopts a handle; sets `IsProcess` from `get_resource_type() === TResourceType::Process`; raises `onOpen`. |
| `getResource()` / `isOpen()` | The handle; whether `is_resource()` is true. |
| `getOwnsResource()` / `setOwnsResource(bool)` | `OwnsResource`. |
| `getIsProcess()` | `IsProcess`: a `proc_open()` handle. Metadata, blocking, timeout, buffer, lock, stat, locality, and flush operations are no-ops (false/null/empty) on a process. |
| `detach()` / `closeStream(): ?bool` | See Ownership. `closeStream()` returns null when nothing was open; otherwise raises `onFinalize`, closes through `closeResource()` when owned (returns that result, false when not owned), then raises `onClose`. |
| `getResourceType(): ?string` | `get_resource_type()` of the handle, or null. |
| `getMetadata(?string $key = null)` | `stream_get_meta_data()`; `[]` (whole) or null (one key) when closed or a process. |
| `getBlocking(): ?bool` / `setBlocking(bool): bool` | Blocking mode (`blocked` metadata). |
| `setTimeout(int $seconds, int $microseconds = 0): bool` / `getTimedOut(): bool` | Socket read timeout; `getTimedOut()` reads `timed_out` metadata and raises `onTimeout` when set. |
| `setChunkSize(int): false\|int` / `setReadBuffer(int): int` / `setWriteBuffer(int): int` | `stream_set_chunk_size()` / `stream_set_read_buffer()` / `stream_set_write_buffer()`; the buffer setters return -1 when closed or a process. |
| `lock(int $operation, bool $nonBlocking = false, ?int &$wouldBlock = null): ?bool` / `unlock(): ?bool` | `flock()`; null when the stream does not support locking. |
| `stat(): array\|false` | `fstat()`. |
| `getIsLocal(): bool` / `getIsTTY(): bool` | `stream_is_local()` / `stream_isatty()`. |
| `fflush(): bool` | Flushes buffered output and raises `onFlush`. |

## Events
All take one `mixed $param`: `onOpen` (the attached resource), `onFinalize` (before close; last chance to drain), `onClose` (the closed resource), `onDetach`, `onError` (error context from the caller), `onTimeout`, `onFlush`.

## Subclassing
- Override `closeResource(mixed $resource): bool` for `pclose()` (pipes) or `proc_close()` (processes); the default is `fclose()`.
- Self-encapsulation: the fields are private; `getResourceDirect()`/`setResourceDirect()` and `getIsProcessDirect()`/`setIsProcessDirect()` are the raw protected accessors, so a subclass can override `getResource()`/`getIsProcess()` without disturbing internal logic.
- `_getZappableSleepProps()` excludes the handle, ownership, and process flag from serialization.
