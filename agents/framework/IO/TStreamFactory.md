# IO/TStreamFactory

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TStreamFactory`**

## Class Info
**Location:** `framework/IO/TStreamFactory.php`
**Namespace:** `Prado\IO`
**Extends:** [`Prado\TComponent`](../TComponent.md)
**Implements:** `Psr\Http\Message\StreamFactoryInterface`
**Since:** 4.3.3

## Overview
The PSR-17 stream factory: every method returns a [`TStream`](./TStream.md). Hand it to a PSR-17 consumer that should build Prado streams. [`THttpFactory`](./Http/INDEX.md) extends it and adds the request, response, and URI factories.

## Methods

| Method | Description |
|---|---|
| `createStream(string $content = ''): StreamInterface` | `TStream::fromString()`, positioned at the start. |
| `createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface` | `TStream::fromFile()`; any registered stream wrapper URI works. Throws `TIOException` when it cannot open. |
| `createStreamFromResource($resource): StreamInterface` | `TStream::fromResource($resource, true)`: the stream owns the resource and closes it (PSR-17 and Guzzle convention). |

## Gotchas
- `createStreamFromResource()` takes ownership, unlike `TStream::fromResource()` and `TStream::for()`, whose default is a borrowed resource.
