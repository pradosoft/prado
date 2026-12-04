# IO/HttpClient/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`HttpClient`**

## Purpose

The PSR-18 HTTP client (`Prado\IO\HttpClient`). `THttpClient` sends a PSR-7 request from [`IO/Http`](../Http/INDEX.md) through an `IHttpHandler` transport and returns the response for every status. Consumers: the external `prado-rpc`. **Since 4.3.3.**

PRADO 4.3.3 has the synchronous client, back-ported from PRADO 4.4 unchanged except where noted below. PRADO 4.4 is the upgrade: it adds `sendAsync()`, `requestAsync()`, `IAsyncHttpHandler`, `TCurlMultiHttpHandler`, `TSocketHttpHandler`, and the fiber-based `IO\Async` layer. Code written for 4.3.3 runs on 4.4 unchanged.

## Classes

- **`THttpClient`** — `ClientInterface`. `sendRequest()` (PSR-18, never throws for a status), `send($request, $options)`, `request($method, $uri, $options)`. Properties `Handler`, `Timeout` (30 s), `ConnectTimeout` (10 s), `FollowRedirects`, `MaxRedirects` (5), `Verify`, `DecodeContent`, `HttpErrors`, `Headers` (default `User-Agent: Prado/<version>`), `BaseUri`. `getHasAvailableHandler()`.
- **`THttpClientOption`** — The `$options` keys: `timeout`, `connect_timeout`, `verify`, `decode_content`, `sink`, `progress`, `token`, `allow_redirects`, `max_redirects`, `http_errors`, and for `request()` `headers`, `body`, `json`, `form_params`, `query`.
- **`IHttpHandler`** — `handle($request, $options): ResponseInterface`, `getIsAvailable()`. A handler sends exactly the request it gets and follows no redirect.
- **`THttpHandler`** — Abstract base: option defaults, the http/https scheme check, request header lines, the sink, header-block parsing, progress. Extends `TApplicationComponent`, so handlers hear `fx` events.
- **`TCurlHttpHandler`** — cURL easy handle; blocks. Bodies up to `POSTFIELDS_MAX` (1 MiB) from memory, larger or unsized ones streamed (`Transfer-Encoding: chunked` when unsized). `CURLOPT_PROTOCOLS` limited to http/https; `CURLOPT_PATH_AS_IS` sends the path's dot segments; `Expect:` off; `CURLOPT_ACCEPT_ENCODING` for `decode_content`.
- **`TCurlTransfer`** — State of one cURL transfer (request, options, handle, sink, header lines, callback error).
- **`TStreamHttpHandler`** — PHP's `http://` wrapper (`allow_url_fopen`); blocks. Headers from `wrapper_data`; the request body is buffered; no decoding.
- **`TCachedHttpClient`** — PSR-18 decorator caching `GET`/`HEAD` 2xx responses of any `ClientInterface` in an `ICache`. Honors `Cache-Control` (`no-store`, `no-cache`, `max-age`) and `Vary` (`*` not stored); `Authorization` and `Cookie` are always in the key. `invalidate()`.
- **`THttpClientEventParameter`** — Request, options, response, exception for `OnBeforeSend`, `OnResponse`, `OnError`.
- **`THttpClientException`** — Base, `TNetworkException` + PSR-18 `ClientExceptionInterface`; `getRequest()` may be null.
- **`THttpNetworkException`** — PSR-18 `NetworkExceptionInterface`: no response (DNS, refused, timeout, broken transfer, invalid response).
- **`THttpRequestException`** — PSR-18 `RequestExceptionInterface`: unsupported scheme, no host, bad sink, too many redirects, unrewindable redirect body.
- **`THttpResponseException`** — Extends `THttpRequestException`; a 4xx/5xx thrown with `HttpErrors`; `getResponse()`, `getStatusCode()`, code = status.

## Handler choice

Without an explicit `Handler`, the client uses the first available of `HANDLERS`: `TCurlHttpHandler`, then `TStreamHttpHandler`. Each handler class is created once per client.

## Differences from PRADO 4.4

| PRADO 4.3.3 | PRADO 4.4 |
|---|---|
| `HANDLERS` is cURL, stream | `HANDLERS` is cURL, socket, stream; `ASYNC_HANDLERS` is multi-cURL, socket |
| No `sendAsync()` / `requestAsync()` | Both return a `TFuture` |
| [`TCancellationToken`](../Async/TCancellationToken.md) has no timeout; a non-null timeout throws `TNotSupportedException` | The timeout cancels the token from the event loop |

## Redirects

`THttpClient::transfer()` follows `301 302 303 307 308` with a `Location`, resolved per RFC 3986 §5.2 (`resolveUri()`, `removeDotSegments()`). 303, and 301/302 of a POST, become GET (HEAD stays HEAD) without a body or `Content-Type`; 307/308 rewind and resend the body, or throw `httpclient_redirect_body_unrewindable`. A change of host, scheme, or port drops `Authorization` and `Cookie`. A non-http(s) `Location` is returned, not followed. `dyBeforeSend`/`dyAfterResponse` run once around the whole chain through `TComponent::callBehaviorsFilter()`.

## Conventions

- The PSR packages are `require-dev` and `suggest` on 4.3, as `psr/log` and `psr/cache` are: an application that uses the client requires `psr/http-message` and `psr/http-client` (and `psr/http-factory` for `THttpFactory`).
- A handler returns a response for every status and throws `THttpNetworkException` only when no complete response arrives.
- `THttpClientOption::TOKEN` cancellation throws the token's `TCancelledException`, not a client exception.
- Response bodies are written to the `sink` (default `php://temp`) and rewound; no handler returns a live socket stream.
- The tests boot PHP's built-in server through `tests/unit/IO/HttpClient/HttpServerTestTrait.php` (router `Fixtures/test-server.php`: `/echo`, `/status/{code}`, `/redirect?status=&to=`, `/redirect-loop`, `/headers`, `/cookies`, `/gzip`, `/deflate`, `/unsized`, `/large?bytes=`, `/slow?delay=`). `HttpHandlerConformanceTestCase` runs the shared cases against every handler. An unsized body in the tests is the harness `TTestPumpStream`, standing in for 4.4's `TPumpStream`.
