# IO/HttpClient/THttpHandler

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpHandler`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpHandler.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** `Prado\TApplicationComponent` (so a handler hears `fx` global events)
**Implements:** [`IHttpHandler`](./IHttpHandler.md)
**Abstract**
**Since:** 4.3.3

## Overview
Shared plumbing of the handlers: option defaults, scheme/host checks, request header lines, the response sink, header-block parsing, content decoding, progress, and cancellation. A concrete handler implements `handle()` (and overrides `getIsAvailable()`, which returns true here).

## Constants
| Constant | Value |
|---|---|
| `SCHEMES` | `['http', 'https']` |
| `CHUNK_SIZE` | `65536` |

## Protected API
- `resolveOptions(array)`: fills `TIMEOUT` 0.0, `CONNECT_TIMEOUT` 0.0, `VERIFY` true, `DECODE_CONTENT` true, `SINK`/`PROGRESS`/`TOKEN` null.
- `assertSendable(request)`: throws [`THttpRequestException`](./THttpRequestException.md) `httpclient_scheme_unsupported` or `httpclient_host_missing`.
- `getTargetUri(request)`: the URI string without fragment.
- `formatHeaderLines(request, array $omit = [])`: `Name: value` lines (`Cookie` values join with `; `, others with `, `); CR, LF, NUL are stripped.
- `getBodyContents(request)`: rewinds and reads the whole body; a read failure becomes `createBodyReadException()` ([`THttpNetworkException`](./THttpNetworkException.md) `httpclient_transport_error`).
- `createSink(request, options)`: `null` -> `TStream::fromTemp()`; a `StreamInterface` as is; a resource wrapped without closing; a non-empty string opened `w+b`; else `httpclient_sink_invalid`.
- `parseHeaderLines(array)`: returns `[version, status, reason, headers]` of the last status line (earlier blocks such as `100 Continue` are discarded; malformed header lines are skipped), or null when there is no valid status line (100-599).
- `createResponse(version, status, reason, headers, body)`: rewinds the body and builds a [`TResponse`](../Http/TResponse.md).
- `hasResponseBody(request, status)`: false for HEAD, 1xx, 204, 304.
- `createDecoder(options, encoding)`, `decodeContent()`, `assertDecodingComplete()`, `renameEncodedHeaders()`: `gzip`/`x-gzip`/`deflate` through `inflate_init()` when `DECODE_CONTENT` and zlib are available; a decoded response moves `Content-Encoding`/`Content-Length` to `X-Encoded-Content-Encoding`/`X-Encoded-Content-Length`. Failures throw `httpclient_decode_failed` / `httpclient_response_incomplete`.
- `reportProgress(options, dlTotal, dl, ulTotal, ul)`, `getToken(options)` ([`TCancellationToken`](../Async/TCancellationToken.md) or null), `createTimeoutException(request, seconds)` (`httpclient_timeout`).
