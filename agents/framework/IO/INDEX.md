# IO/INDEX.md

### Directories
[framework](../INDEX.md) / **`IO`**

## Purpose

Input/output for the Prado framework (`Prado\IO`): text writers, the TAR extractor, stream notifications, and, since 4.3.3, the PSR-7 stream and URI layer with its resource base, stream filters, the cancellation token, and (in subdirectories) the PSR-7 HTTP messages and the synchronous PSR-18 HTTP client, back-ported from PRADO 4.4. The PSR interfaces come from `psr/http-message`, `psr/http-client`, and `psr/http-factory`, which 4.3 lists in `require-dev` and `suggest`.

## Subdirectories

| Directory | Contents |
|---|---|
| [Async/](Async/INDEX.md) | [`TCancellationToken`](Async/TCancellationToken.md), the cooperative cancellation the HTTP client handlers check. PRADO 4.4 adds the fiber-based async layer. |
| [Filter/](Filter/INDEX.md) | [`TStreamFilter`](Filter/TStreamFilter.md), the base of PHP stream filters, and [`TStreamFilterHandle`](Filter/TStreamFilterHandle.md). |
| [Http/](Http/INDEX.md) | PSR-7 HTTP messages (`TMessage`, `TRequest`, `TResponse`) and the PSR-17 `THttpFactory`. |
| [HttpClient/](HttpClient/INDEX.md) | The synchronous PSR-18 [`THttpClient`](HttpClient/THttpClient.md), its `IHttpHandler` transports (`TCurlHttpHandler`, `TStreamHttpHandler`), `TCachedHttpClient`, and the PSR-18 exceptions. |
| [Stream/](Stream/INDEX.md) | [`TStreamDecorator`](Stream/TStreamDecorator.md), the base of PSR-7 stream decorators. |

`Prado\IO\Rpc` (the JSON-RPC and XML-RPC clients) is the `pradosoft/prado-rpc` package, built on `HttpClient/`.

## Classes

### Text Writers

All writers implement [ITextWriter](./ITextWriter.md) (`write($str)`, `flush()`); `writeLine()` is on `TTextWriter`.

- **[ITextWriter](./ITextWriter.md)** — Interface for text output.
- **[TTextWriter](./TTextWriter.md)** — In-memory buffer. `write()` / `writeLine()` accumulate output; `flush()` returns the buffer and resets it. Use to capture output as a string.
- **[TOutputWriter](./TOutputWriter.md)** — `flush()` also echoes to the PHP output.
- **[TStdOutWriter](./TStdOutWriter.md)** — `flush()` also writes to `STDOUT` (CLI).

### Archive

- **[TTarFileExtractor](./TTarFileExtractor.md)** — Extracts TAR archives (plain, gzip, bzip2, LZMA; local or `http://`/`ftp://`), with atomic extraction, restore on failure, conflict modes, a manifest, and Zip Slip and symlink defense. A remote archive is downloaded to a temp file first; the temp file is removed at the close of each operation, or by `__destruct()` when retained.

### Resources and Streams (@since 4.3.3)

- **[IResource](./IResource.md)** — Contract of an object that owns a PHP resource handle: `getResource()`, `detach()`, `closeStream()`, `isOpen()`, `getMetadata()`.
- **[TResource](./TResource.md)** — Abstract implementation: ownership, metadata, blocking, timeout, buffers, locking, `fstat()`, and the `onOpen`/`onFinalize`/`onClose`/`onDetach`/`onError`/`onTimeout`/`onFlush` events.
- **[TResourceType](./TResourceType.md)** — Enumerates the `get_resource_type()` names (`Stream`, `Process`, `Curl`).
- **[TStream](./TStream.md)** — PSR-7 `StreamInterface` over a PHP stream: `for()`, `fromFile()`, `fromString()`, `fromMemory()`, `fromTemp()`, `fromResource()`, `asResource()`. Native filters attach with `appendFilter()`/`prependFilter()`; `dyRead`, `dyWrite`, and `dyIs*` behaviors filter reads, writes, and capabilities.
- **[TStreamFactory](./TStreamFactory.md)** — PSR-17 `StreamFactoryInterface`; `THttpFactory` extends it.
- **[TStreamResourceWrapper](./TStreamResourceWrapper.md)** — Exposes any `StreamInterface` as a PHP stream resource (`prado-stream://`).

### URIs (@since 4.3.3)

- **[TResourceUri](./TResourceUri.md)** — Immutable PSR-7 `UriInterface` (RFC 3986) for files, `php://`, sockets, and HTTP; default ports are dropped from the authority.
- **[TUriDefaultPort](./TUriDefaultPort.md)** — The default port of each scheme; `forScheme()`.

### Stream Notifications

- **[TStreamNotificationCallback](./TStreamNotificationCallback.md)** — Stream context notification handler. Wraps PHP stream notification callbacks for monitoring file downloads (progress, authentication prompts, etc.).
- **[TStreamNotificationParameter](./TStreamNotificationParameter.md)** — Event parameter for stream notifications. Properties: `notification`, `severity`, `message`, `messageCode`, `bytesTransferred`, `bytesMax`.

## Gotchas

- `TTextWriter::flush()` **clears** the internal buffer — only call it when you're done accumulating output.
- `TStream::for()` and `fromResource()` borrow a resource (never closed); `fromFile()`, `fromString()`, `fromMemory()`, `fromTemp()`, and `TStreamFactory::createStreamFromResource()` own theirs.
- A [`TStream`](TStream.md) read returns at most 1 MiB per call, and a seek past the end of a memory or temp stream is emulated on PHP 8.2.
- A `TCancellationToken` cannot time out on 4.3 (`TNotSupportedException`); cancel it explicitly. Its reason is a [`TCancelledException`](../Exceptions/TCancelledException.md).
- `TTarFileExtractor` downloads remote archives synchronously, blocking execution.
