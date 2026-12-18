# IO/HttpClient/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`HttpClient`**

## Purpose

The PSR-18 HTTP client (`Prado\IO\HttpClient`). [`THttpClient`](./THttpClient.md) sends a PSR-7 request from [`IO/Http`](../Http/INDEX.md) through an [`IHttpHandler`](./IHttpHandler.md) transport and returns the response for every status. Consumers: the external `prado-rpc`. **Since 4.3.3.**

PRADO 4.3.3 has the synchronous client, back-ported from PRADO 4.4 unchanged except where noted below. PRADO 4.4 is the upgrade: it adds `sendAsync()`, `requestAsync()`, `IAsyncHttpHandler`, `TCurlMultiHttpHandler`, `TSocketHttpHandler`, and the fiber-based `IO\Async` layer. Code written for 4.3.3 runs on 4.4 unchanged.

## Classes

| Class | Role |
|---|---|
| [`THttpClient`](./THttpClient.md) | The PSR-18 `ClientInterface`: `sendRequest()`, `send()`, `request()`; redirects, defaults, behaviors, events. |
| [`THttpClientOption`](./THttpClientOption.md) | The `$options` keys. |
| [`IHttpHandler`](./IHttpHandler.md) | Transport contract; sends exactly one request, follows no redirect. |
| [`THttpHandler`](./THttpHandler.md) | Abstract handler base (extends `TApplicationComponent`, so handlers hear `fx` events). |
| [`TCurlHttpHandler`](./TCurlHttpHandler.md), [`TCurlTransfer`](./TCurlTransfer.md) | cURL easy handle; blocks; transfer state object. |
| [`TStreamHttpHandler`](./TStreamHttpHandler.md) | PHP `http://` wrapper (`allow_url_fopen`); blocks. |
| [`TCachedHttpClient`](./TCachedHttpClient.md) | PSR-18 caching decorator for GET/HEAD. |
| [`THttpClientEventParameter`](./THttpClientEventParameter.md) | Parameter of `OnBeforeSend`, `OnResponse`, `OnError`. |
| [`THttpClientException`](./THttpClientException.md) | Base ([`TNetworkException`](../../Exceptions/TNetworkException.md) + PSR-18). Subclasses: [`THttpNetworkException`](./THttpNetworkException.md) (no response), [`THttpRequestException`](./THttpRequestException.md) (cannot send), [`THttpResponseException`](./THttpResponseException.md) (4xx/5xx with `HttpErrors`). |

## Handler choice

Without an explicit `Handler`, the client uses the first available of `HANDLERS`: [`TCurlHttpHandler`](./TCurlHttpHandler.md), then [`TStreamHttpHandler`](./TStreamHttpHandler.md). Each handler class is created once per client.

## Differences from PRADO 4.4

| PRADO 4.3.3 | PRADO 4.4 |
|---|---|
| `HANDLERS` is cURL, stream | `HANDLERS` is cURL, socket, stream; `ASYNC_HANDLERS` is multi-cURL, socket |
| No `sendAsync()` / `requestAsync()` | Both return a `TFuture` |
| [`TCancellationToken`](../Async/TCancellationToken.md) has no timeout; a non-null timeout throws `TNotSupportedException` | The timeout cancels the token from the event loop |

## Redirects

The client follows redirects, never a handler, so every handler behaves alike; rules (status handling, method change, body rewind, credential-header dropping, `SINK` behavior) are in [`THttpClient`](./THttpClient.md#redirects). A handler must therefore return a 3xx response untouched.

## Conventions

- The PSR packages are `require-dev` and `suggest` on 4.3, as `psr/log` and `psr/cache` are: an application that uses the client requires `psr/http-message` and `psr/http-client` (and `psr/http-factory` for `THttpFactory`).
- A handler returns a response for every status and throws [`THttpNetworkException`](./THttpNetworkException.md) only when no complete response arrives.
- [`THttpClientOption::TOKEN`](./THttpClientOption.md) cancellation throws the token's `TCancelledException`, not a client exception.
- Response bodies are written to the `sink` (default `php://temp`) and rewound; no handler returns a live socket stream.
- The tests boot PHP's built-in server through `tests/unit/IO/HttpClient/HttpServerTestTrait.php` (router `Fixtures/test-server.php`: `/echo`, `/status/{code}`, `/redirect?status=&to=`, `/redirect-loop`, `/headers`, `/cookies`, `/gzip`, `/deflate`, `/unsized`, `/large?bytes=`, `/slow?delay=`). `HttpHandlerConformanceTestCase` runs the shared cases against every handler. An unsized body in the tests is the harness `TTestPumpStream`, standing in for 4.4's `TPumpStream`.
