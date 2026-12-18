# IO/Stream/TStreamDecorator

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Stream](./INDEX.md) / **`TStreamDecorator`**

## Class Info
**Location:** `framework/IO/Stream/TStreamDecorator.php`
**Namespace:** `Prado\IO\Stream`
**Extends:** [`Prado\TComponent`](../../TComponent.md)
**Implements:** `Psr\Http\Message\StreamInterface`
**Abstract:** yes
**Since:** 4.3.3

## Overview
Wraps a PSR-7 stream and forwards every `StreamInterface` method to it. A subclass overrides only the methods whose behavior it changes (a read window, a cache), and because the decorator is itself a `StreamInterface`, decorators compose. PRADO 4.4 adds the decorators built on it; 4.3.3 has only the base.

## Members

| Member | Description |
|---|---|
| `CHUNK_SIZE` | 8192; the read size of `getContents()`. |
| `__construct(?StreamInterface $stream = null)` | Binds the inner stream. Null defers it to a subclass that builds it lazily by overriding `getStream()`. |
| `getStream(): StreamInterface` | The inner stream; every forwarder reads it through this accessor, so an override is honored everywhere. Throws `\Error` while unbound. |
| `setStreamDirect()` / `clearStreamDirect(): ?StreamInterface` | Protected raw accessors. `clearStreamDirect()` releases and returns the inner stream, leaving the decorator unbound (for teardown, not mid-use). |
| `close()`, `detach()`, `getSize()`, `tell()`, `eof()`, `isSeekable()`, `seek()`, `rewind()`, `isWritable()`, `write()`, `isReadable()`, `read()`, `getMetadata()` | Forward unchanged. |
| `getContents(): string` | Drains by calling this decorator's own `read(CHUNK_SIZE)` until `eof()` or an empty read, so a subclass's windowing or caching stays in effect. |
| `__toString(): string` | Seeks to 0 when seekable and returns `getContents()`; a failure propagates. |

## Gotchas
- A seek error in `__toString()` is not swallowed (unlike [`TStream::__toString()`](../TStream.md), which ignores a behavior-vetoed seek).
