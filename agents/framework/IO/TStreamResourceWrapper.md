# IO/TStreamResourceWrapper

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TStreamResourceWrapper`**

## Class Info
**Location:** `framework/IO/TStreamResourceWrapper.php`
**Namespace:** `Prado\IO`
**Extends:** none (a PHP stream-wrapper class)
**Since:** 4.3.3

## Overview
Exposes a PSR-7 `StreamInterface` as a native PHP stream *resource*, for built-ins and extensions that accept only a resource (`fgetcsv()`, `stream_copy_to_stream()`, `CURLOPT_FILE`). It is the inverse of `TStream::fromResource()` and is normally reached through [`TStream::asResource($stream)`](./TStream.md).

It implements PHP's stream-wrapper prototype and registers under the `prado-stream` scheme (`PROTOCOL`). `getResource($stream)` registers the wrapper once per process, passes the target through a stream context, and `fopen()`s `prado-stream://stream`; PHP then calls the `stream_*` methods, which forward to the stream. It is not instantiated directly.

```php
$stream   = TStream::fromString("name,score\nAda,99\n");
$resource = TStream::asResource($stream);
$header   = fgetcsv($resource, escape: '');
fclose($resource);   // frees the view; $stream stays open
```

## Methods

| Method | Description |
|---|---|
| `static getResource(StreamInterface $stream)` | Opens the proxy. Mode is `r+` when readable and writable, `r` when only readable, `w` when only writable; a stream that is neither throws `TInvalidDataValueException` (`streamresourcewrapper_unusable_stream`). |
| `static register()` / `isRegistered()` / `getRegisteredWrappers()` | Wrapper registration (`stream_wrapper_register()`, `stream_get_wrappers()`). |
| `stream_open`, `stream_read`, `stream_write`, `stream_tell`, `stream_eof`, `stream_seek` | Forward to the stream; `stream_seek()` returns false when it is not seekable. |
| `stream_stat()` / `url_stat()` | A synthetic `fstat()` (mode from the open mode, size from `getSize()` or 0) / a zeroed array. |

## Gotchas
- Closing the resource does not close the underlying stream; its owner does.
- It defines no `stream_close()`, `stream_flush()`, or `stream_cast()`, so `stream_select()` cannot use the resource.
- A future general-purpose custom-protocol base (`Util/TStreamWrapper`) is a separate class and does not exist in 4.3.3.
