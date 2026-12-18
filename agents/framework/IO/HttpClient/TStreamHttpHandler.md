# IO/HttpClient/TStreamHttpHandler

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`TStreamHttpHandler`**

## Class Info
**Location:** `framework/IO/HttpClient/TStreamHttpHandler.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`THttpHandler`](./THttpHandler.md)
**Since:** 4.3.3

## Overview
Sends a request through PHP's `http://` stream wrapper; needs `allow_url_fopen` and no extension, and blocks the process. The fallback of [`THttpClient`](./THttpClient.md) when cURL is missing. `getIsAvailable()` reads `allow_url_fopen` through `FILTER_VALIDATE_BOOLEAN`.

## Constants
| Constant | Value |
|---|---|
| `TIMEOUT_TOLERANCE` | `0.05` s; a failed open this close to the deadline counts as a timeout |

## Behavior
- Response headers come from the stream's `wrapper_data`; no redirect is followed (`follow_location` 0); `ignore_errors` is on so 4xx/5xx bodies are read.
- The request body is read fully into memory (`content`); protocol versions other than 1.0 are sent as 1.1.
- `TIMEOUT` applies to the connect and each read, and is also checked in total between reads; `CONNECT_TIMEOUT` is not separate. Timeouts throw `httpclient_timeout`.
- The wrapper does not decode compressed bodies and the handler sends no `Accept-Encoding`; `DECODE_CONTENT` has no effect.
- A body shorter than `Content-Length` (when a body is expected) throws `httpclient_response_incomplete`.
- `VERIFY` maps to `ssl` context options (`verify_peer`, `verify_peer_name`, `cafile`/`capath`); SNI on.
- `TOKEN` is checked before the open and after each chunk; progress reports `(Content-Length, downloaded, 0, 0)`.

## Protected API
`isNearDeadline(?int $deadline)`, `createContext(request, options)`.
