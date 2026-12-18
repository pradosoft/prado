# IO/HttpClient/TCurlHttpHandler

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`TCurlHttpHandler`**

## Class Info
**Location:** `framework/IO/HttpClient/TCurlHttpHandler.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`THttpHandler`](./THttpHandler.md)
**Since:** 4.3.3

## Overview
Sends a request with a cURL easy handle; `curl_exec()` blocks. It is the first choice of [`THttpClient`](./THttpClient.md) when cURL is loaded. `getIsAvailable()` is `function_exists('curl_init')`.

## Constants
| Constant | Value |
|---|---|
| `POSTFIELDS_MAX` | `1048576` (largest request body sent from memory) |

## Behavior
- Protocols limited to http/https (`CURLOPT_PROTOCOLS_STR`, or `CURLOPT_PROTOCOLS` on older cURL); `FOLLOWLOCATION` off; `CURLOPT_PATH_AS_IS` on (dot segments are sent); `Expect:` suppressed; `CURLOPT_HTTP_CONTENT_DECODING` off (the handler decodes).
- `Timeout`/`ConnectTimeout` in milliseconds. `Verify` sets peer and host checks and a CA file or directory.
- Request body: size 0 sends no body (an empty `POSTFIELDS` for methods other than GET/HEAD); known size up to `POSTFIELDS_MAX` goes from memory; larger or unsized is uploaded through a read callback, with `Content-Length` known or `Transfer-Encoding: chunked` when unsized and not already set.
- `DECODE_CONTENT` with zlib: adds `Accept-Encoding: gzip, deflate` unless the request has one, and decodes in the write callback (see [`THttpHandler`](./THttpHandler.md)).
- Progress and `TOKEN` use the progress callback (`XFERINFO`, or `PROGRESSFUNCTION` on PHP 8.1); a cancel aborts the transfer and the token's `TCancelledException` is thrown.
- Callbacks hold the handler through a `WeakReference` so the handle/transfer cycle does not keep the handler (a global-event listener) alive.
- Failures: a callback exception, then `CURLE_OPERATION_TIMEDOUT` with a timeout set (`httpclient_timeout`), `CURLE_UNSUPPORTED_PROTOCOL` ([`THttpRequestException`](./THttpRequestException.md)), any other error as [`THttpNetworkException`](./THttpNetworkException.md) `httpclient_transport_error`.

## Protected API
`createTransfer()` returns a configured [`TCurlTransfer`](./TCurlTransfer.md); `applyBody()`, `applyVerify()`, `getCurlHttpVersion()` (1.0, 2/2.0, else 1.1), `completeTransfer()`, `prepareDecoder()`, `getTransferError()`. The split exists so PRADO 4.4's multi-cURL handler reuses it.
