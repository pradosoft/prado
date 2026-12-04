# IO/INDEX.md

### Directories
[framework](../INDEX.md) / **`IO`**

## Purpose

Input/output utilities for the Prado framework: text writer abstractions, archive extraction, the PSR-7 stream and URI layer, and the PSR-18 HTTP client.

## Subdirectories

| Directory | Contents |
|---|---|
| [Async/](Async/INDEX.md) | [`TCancellationToken`](Async/TCancellationToken.md), the cooperative cancellation the HTTP client handlers check. PRADO 4.4 adds the fiber-based async layer. |
| [Filter/](Filter/INDEX.md) | `TStreamFilter`, the base of PHP stream filters, and `TStreamFilterHandle`. |
| [Http/](Http/INDEX.md) | PSR-7 HTTP messages (`TMessage`, `TRequest`, `TResponse`) and the PSR-17 `THttpFactory`. |
| [HttpClient/](HttpClient/INDEX.md) | The synchronous PSR-18 `THttpClient`, its `IHttpHandler` transports (`TCurlHttpHandler`, `TStreamHttpHandler`), `TCachedHttpClient`, and the PSR-18 exceptions. |
| [Stream/](Stream/INDEX.md) | `TStreamDecorator`, the base of PSR-7 stream decorators. |

`Prado\IO\Rpc` (the JSON-RPC and XML-RPC clients) is the `pradosoft/prado-rpc` package, built on `HttpClient/`.

## Classes

### Text Writers

All writers implement [ITextWriter](./ITextWriter.md).

- **[ITextWriter](./ITextWriter.md)** — Interface: `write(string)`, `writeLine(string)`, `flush(): string`.

- **[TTextWriter](./TTextWriter.md)** — In-memory buffer. `write()` / `writeLine()` accumulate output; `flush()` returns the buffer and resets it. Use when you need to capture output as a string.

- **[TOutputWriter](./TOutputWriter.md)** — Writes directly to PHP output buffer (`echo`-equivalent).

- **[TStdOutWriter](./TStdOutWriter.md)** — Writes to `STDOUT` stream (useful in CLI context).

### Archive

- **[TTarFileExtractor](./TTarFileExtractor.md)** — Extracts TAR archives (local paths or remote `http://`/`ftp://` URLs). Remote archives are downloaded to a temp file first and cleaned up in `__destruct()`. Constructor takes the tar filename; call `extract($targetPath)` to unpack. `extractModify()` can rewrite extracted paths.

### Streams and URIs (PSR-7)

Back-ported from PRADO 4.4 in 4.3.3. They implement the `psr/http-message` interfaces, which 4.3 lists in `require-dev` and `suggest`.

- **`IResource`** / **`TResource`** — The handle lifecycle and metadata of a PHP resource; `TResourceType` names the resource kinds.
- **`TStream`** — PSR-7 `StreamInterface` over a PHP stream resource: `TStream::for()` (a string, a resource, or a `StreamInterface`), `fromMemory()`, `fromTemp()`, `fromFile()`. Filters attach with `appendFilter()`/`prependFilter()`. `dyRead`, `dyWrite`, and `dyIs*` behaviors filter reads, writes, and capabilities through `TComponent::callBehaviorsFilter()`.
- **`TStreamFactory`** — PSR-17 `StreamFactoryInterface`; `THttpFactory` extends it.
- **`TStreamResourceWrapper`** — Exposes any `StreamInterface` as a PHP stream resource.
- **`TResourceUri`** — PSR-7 `UriInterface`; `TUriDefaultPort` holds the default ports of the schemes.

### Stream Notifications

- **[TStreamNotificationCallback](./TStreamNotificationCallback.md)** — Stream context notification handler. Wraps PHP stream notification callbacks for monitoring file downloads (progress, authentication prompts, etc.).

- **[TStreamNotificationParameter](./TStreamNotificationParameter.md)** — Event parameter for stream notifications. Properties: `notification`, `severity`, `message`, `messageCode`, `bytesTransferred`, `bytesMax`.

## Gotchas

- `TTextWriter::flush()` **clears** the internal buffer — only call it when you're done accumulating output.
- `TTarFileExtractor` stores the temp download path in `_temp_tarname`; it is deleted automatically in `__destruct()`.
- Remote TAR downloads are synchronous and block execution.
