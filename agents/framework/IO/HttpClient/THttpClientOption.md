# IO/HttpClient/THttpClientOption

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpClientOption`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpClientOption.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** `Prado\TEnumerable`
**Since:** 4.3.3

## Overview
Names the keys of the `$options` array accepted by [`THttpClient::send()`/`request()`](./THttpClient.md) and every [`IHttpHandler`](./IHttpHandler.md). A per-call option overrides the client property of the same meaning.

| Constant | Key | Type | Meaning |
|---|---|---|---|
| `TIMEOUT` | `timeout` | float | Seconds for the whole transfer; 0 = no limit. |
| `CONNECT_TIMEOUT` | `connect_timeout` | float | Seconds to connect; 0 = no limit (the stream handler has no separate connect timeout). |
| `VERIFY` | `verify` | bool\|string | Verify the TLS peer, or the CA file/directory to verify with. |
| `DECODE_CONTENT` | `decode_content` | bool | Ask for and decode `gzip`/`deflate` bodies. |
| `SINK` | `sink` | StreamInterface\|resource\|string | Where the body is written: stream, stream resource, or file path (default `php://temp`). |
| `PROGRESS` | `progress` | callable | `(int $downloadTotal, int $downloaded, int $uploadTotal, int $uploaded)`; a total is 0 when unknown. |
| `TOKEN` | `token` | [`TCancellationToken`](../Async/TCancellationToken.md) | Cancels the transfer; throws the token's `TCancelledException`. |
| `ALLOW_REDIRECTS` | `allow_redirects` | bool | Whether the client follows redirects. |
| `MAX_REDIRECTS` | `max_redirects` | int | Longest chain followed. |
| `HTTP_ERRORS` | `http_errors` | bool | Whether `send()` throws [`THttpResponseException`](./THttpResponseException.md) for 4xx/5xx. |
| `HEADERS` | `headers` | array | `request()` only: headers by name. |
| `BODY` | `body` | mixed | `request()` only: string, stream, or resource. |
| `JSON` | `json` | mixed | `request()` only: value sent as a JSON body. |
| `FORM_PARAMS` | `form_params` | array | `request()` only: URL-encoded form body. |
| `QUERY` | `query` | array\|string | `request()` only: replaces the URI's query. |

Handlers read only the first seven (`THttpHandler::resolveOptions()` supplies their defaults: timeouts 0.0, `VERIFY` true, `DECODE_CONTENT` true, others null).
