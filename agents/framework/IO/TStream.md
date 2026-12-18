# IO/TStream

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TStream`**

## Class Info
**Location:** `framework/IO/TStream.php`
**Namespace:** `Prado\IO`
**Extends:** [`TResource`](./TResource.md)
**Implements:** `Psr\Http\Message\StreamInterface`
**Since:** 4.3.3

## Overview
The byte stream of the IO layer: wraps one PHP stream resource and implements PSR-7 `StreamInterface`, so it can be passed to any PSR-7 consumer. Readable, writable, and seekable follow the mode and metadata of the wrapped resource. [`TResource`](./TResource.md) supplies the handle lifecycle, ownership, and events; PSR-7 getters double as Prado properties (`->Size`, `->Metadata`, `->URI`).

## Construction

| Named constructor | Result |
|---|---|
| `for(mixed $source): StreamInterface` | Coercion: a `StreamInterface` is returned as is; a resource is wrapped (not owned); null gives an empty temp stream; a string, a scalar other than bool, or an object with `__toString()` gives an in-memory stream of its string; anything else throws `TIOException` (`stream_open_failed`). |
| `fromFile(string $filename, string $mode = 'rb', bool $useIncludePath = false, mixed $context = null): self` | `fopen()`; any registered wrapper works (`compress.zlib://`, `php://filter/...`, `data://`). Throws `TIOException` (`stream_open_failed`) carrying the underlying PHP reason. Owned. |
| `fromString(string $data = ''): self` | A temp stream holding `$data`, rewound. |
| `fromMemory(string $mode = 'r+b'): self` | `php://memory`. |
| `fromTemp(int $maxMemoryBytes = 2097152): self` | `php://temp/maxmemory:N`, which spills to disk past the limit. |
| `fromResource(mixed $resource, bool $owns = false): self` | Wraps an open resource. |
| `asResource(StreamInterface $stream)` | The inverse: a native resource proxying any PSR-7 stream, through [`TStreamResourceWrapper`](./TStreamResourceWrapper.md). |

`attachResource()` runs `detectCapabilities()`: a mode with `r` or `+` is readable, one with `w`, `a`, `x`, `c`, or `+` is writable, and seekability comes from metadata. Closing or detaching resets the capabilities, size cache, URI, and filter handles. A clone is a non-owning view with no filter handles.

## PSR-7 Behavior
- `read($length)` reads at most `READ_CHUNK_SIZE` (1 MiB) per call, so an untrusted `$length` cannot force a huge allocation; PSR-7 permits a short read. A negative length, an unreadable stream, a detached stream, or a failed read throws `\RuntimeException`; `0` returns `''`.
- `getContents()` is `stream_get_contents()`. `__toString()` seeks to 0 (ignoring a seek veto) and returns the contents; a read failure propagates (as Guzzle does) instead of returning `''`.
- `getSize()` is the `fstat()` size for a regular file, memory, or temp stream, cached until the next `write()`; null for a pipe, socket, or device (their `fstat()` size is 0 whatever they hold).
- `write()` invalidates the size cache, fills a past-end gap, then writes; failure throws `\RuntimeException`.
- `seek()` throws when not seekable (or behavior-vetoed) or on failure, and raises `onSeek` on success. A position past the end is valid on every seekable stream: the size is unchanged until a `write()` fills the gap with NUL bytes. PHP 8.2 refuses that seek on `php://memory` and `php://temp` (bug #52335), so `seekPastEnd()` records the position in `_pastEndPosition`, moves the pointer to the end, and `tell()`/`read()`/`write()` honor it (`fillPastEndGap()`); PHP 8.3 handles it natively.
- `tell()` returns the recorded past-end position when there is one. `eof()` is true when detached or `feof()`.

## Filters
`appendFilter($name, ?int $mode = null, mixed $params = null)` and `prependFilter(...)` attach a native PHP filter and return a [`TStreamFilterHandle`](./Filter/TStreamFilterHandle.md) (false when detached or when [`TStreamFilter::attach()`](./Filter/TStreamFilter.md) does not attach it). `$name` is a registered filter name (`zlib.inflate`; default mode `STREAM_FILTER_ALL`) or a `TStreamFilter` subclass class-string, which is registered once with `registerOnce()` and supplies its own name and default mode.

| Method | Description |
|---|---|
| `removeFilter(mixed $filter): bool` | Detaches and untracks a filter by handle, name (the first match), or raw resource; the source of truth that `TStreamFilterHandle::remove()` calls. False when not attached or when PHP keeps the filter (its final flush failed). |
| `forgetFilter(mixed $filter): void` | Untracks without detaching. |
| `getFilterHandle()` / `getFilterIndex()` / `hasFilter()` | Look up by handle, name, or resource; index 0 is the front of the stack. |
| `getFilters(): array` / `getFilterNames(): array` | Handles / names in stack order. |
| `static getAvailableFilters()` / `static filterExists($name)` | Filters registered in the process (`stream_get_filters()`). |

## Events and Dynamic Events
- `onEndOfFile($length)` — raised when a read returns `''` at EOF; `onSeek($offset)`; plus the [`TResource`](./TResource.md) events. `onError('read'|'write'|'getContents')` is raised before an exception is thrown.
- Behaviors filter through `callBehaviorsFilter()`: `dyRead($data, $length)`, `dyWrite($written, $data)`, and `dyIsReadable`/`dyIsWritable`/`dyIsSeekable($flag)`, where returning false denies the capability.

## Subclassing
`getReadableDirect()`/`setReadableDirect()` (and the Writable, Seekable, Size, URI, Filters, and PastEndPosition pairs) are the raw protected accessors, so a pipe or socket subclass overrides `isReadable()`, `isWritable()`, and `isSeekable()` without disturbing internal logic. `isRegularFileMode()` and `resolveFilter()` are protected hooks. `_getZappableSleepProps()` excludes the filter handles, capability flags, size, URI, and past-end position from serialization.

## Gotchas
- `for()` and `fromResource()` default to a borrowed resource; `fromFile()`, `fromString()`, `fromMemory()`, `fromTemp()`, and the PSR-17 `createStreamFromResource()` own theirs.
- The `TStream` docblock mentions a `TPhpStreamBehavior` (fread/fwrite aliases) that is not in 4.3.3.
