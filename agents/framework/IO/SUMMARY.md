# IO/SUMMARY.md

Input/output: text writers, the TAR extractor, stream notifications, and (since 4.3.3, back-ported from PRADO 4.4) the PSR-7 stream and URI layer on a resource base, stream filters, the cancellation token, and, in subdirectories, the PSR-7 messages (`Http/`) and the synchronous PSR-18 HTTP client (`HttpClient/`).

## Classes

- **`ITextWriter`** — Interface: `write($str)`, `flush()`.
- **`TTextWriter`** — In-memory buffer; `write()`/`writeLine()` accumulate output; `flush()` returns buffer and resets it.
- **`TOutputWriter`** — `TTextWriter` that also echoes on `flush()`.
- **`TStdOutWriter`** — `TTextWriter` that also writes to `STDOUT` on `flush()` (CLI).
- **`TTarFileExtractor`** — Extracts TAR archives (plain, gzip, bzip2, LZMA; local or remote); atomic mode, restore on failure, conflict modes, manifest, Zip Slip and symlink defense.
- **`TStreamNotificationCallback`** — Stream context notification handler for monitoring file downloads.
- **`TStreamNotificationParameter`** — Event parameter for stream notifications.
- **`IResource`** / **`TResource`** / **`TResourceType`** — Contract, abstract base, and type names for an owned PHP resource handle.
- **[`TStream`](TStream.md)** — PSR-7 stream over a PHP stream resource; named constructors, native filters, `dy` behaviors.
- **`TStreamFactory`** — PSR-17 stream factory; **`TStreamResourceWrapper`** — a PSR-7 stream as a PHP resource.
- **`TResourceUri`** / **`TUriDefaultPort`** — PSR-7 URI and the default port of each scheme.

## Subdirectories

- **`Async/`** — `TCancellationToken`.
- **`Filter/`** — `TStreamFilter`, `TStreamFilterHandle`.
- **`Stream/`** — `TStreamDecorator`.
- **`Http/`** — PSR-7 messages and PSR-17 `THttpFactory` ([INDEX](Http/INDEX.md)).
- **`HttpClient/`** — PSR-18 [`THttpClient`](HttpClient/THttpClient.md), handlers, exceptions ([INDEX](HttpClient/INDEX.md)).
