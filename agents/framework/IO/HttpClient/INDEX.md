# IO/HttpClient/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`HttpClient`**

## Purpose

The PSR-18 HTTP client (`Prado\IO\HttpClient`). `THttpClient` sends a PSR-7 request from [`IO/Http`](../Http/INDEX.md) through an `IHttpHandler` transport and returns the response for every status. Consumers: `Prado\IO\Rest\TRestClient`, `TEtcdCache`, `TReCaptcha2`, `TPasswordStrengthValidator`, and the external `prado-rpc`. **Since 4.4.0.**

## Classes

- **`THttpClient`** — `ClientInterface`. `sendRequest()` (PSR-18, never throws for a status), `send($request, $options)`, `sendAsync()` (a `TFuture`, run in a new fiber), `request($method, $uri, $options)`, `requestAsync()`. Properties `Handler`, `Timeout` (30 s), `ConnectTimeout` (10 s), `FollowRedirects`, `MaxRedirects` (5), `Verify`, `DecodeContent`, `HttpErrors`, `Headers` (default `User-Agent: Prado/<version>`), `BaseUri`, `CredentialHeaders` (`DEFAULT_CREDENTIAL_HEADERS`). `getHasAvailableHandler()`.
- **`THttpClientOption`** — The `$options` keys: `timeout`, `connect_timeout`, `verify`, `min_tls_version`, `decode_content`, `sink`, `progress`, `token`, `allow_redirects`, `max_redirects`, `http_errors`, and for `request()` `headers`, `body`, `json`, `form_params`, `query`.
- **`IHttpHandler`** — `handle($request, $options): ResponseInterface`, `getIsAvailable()`. A handler sends exactly the request it gets and follows no redirect.
- **`IAsyncHttpHandler`** — Adds `handleAsync(): TFuture`.
- **`THttpHandler`** — Abstract base: option defaults, the http/https scheme check, request header lines, the sink, header-block parsing, `gzip`/`deflate` decoding (`createDecoder()`, `decodeContent()`, `renameEncodedHeaders()`), progress. Extends `TApplicationComponent`, so handlers hear `fx` events.
- **`TCurlHttpHandler`** — cURL easy handle; blocks. Bodies up to `POSTFIELDS_MAX` (1 MiB) from memory, larger or unsized ones streamed (`Transfer-Encoding: chunked` when unsized). `CURLOPT_PROTOCOLS` limited to http/https; `CURLOPT_PATH_AS_IS` sends the path's dot segments; `Expect:` off; with `decode_content` asks for `gzip, deflate` (unless the request has `Accept-Encoding`), decodes them itself (`CURLOPT_HTTP_CONTENT_DECODING` off), and renames `Content-Encoding`/`Content-Length` to `X-Encoded-*`, as the socket handler does. The handle's callbacks are static and hold the handler through a `WeakReference`: the handle, its callbacks and the transfer form a cycle, and a strong reference would keep the handler (a global `fx` listener) alive until the cycle collector runs.
- **`TCurlMultiHttpHandler`** — cURL multi handle pumped by a loop timer (`PollInterval`, 10 ms; `MaxConnections`); yields in a fiber; `fxPrepareForFork` releases an idle multi handle.
- **`TCurlTransfer`** — State of one cURL transfer (request, options, handle, sink, header lines, body decoder, callback error).
- **`TSocketHttpHandler`** — HTTP/1.1 over `TSocketStream::connectAsync()`, `enableCryptoAsync()`, and `TAsyncStream`; yields in a fiber. `Connection: close`; chunked request and response bodies; skips `1xx`; decodes `gzip`/`deflate` with zlib and renames `Content-Encoding`/`Content-Length` to `X-Encoded-*`. `MAX_HEADER_SIZE` 64 KiB.
- **`TStreamHttpHandler`** — PHP's `http://` wrapper (`allow_url_fopen`); blocks. Headers from `wrapper_data`; the request body is buffered; no decoding; a body shorter than its `Content-Length` throws `httpclient_response_incomplete`.
- **`TCachedHttpClient`** — PSR-18 decorator caching `GET`/`HEAD` 2xx responses, except `206`, of any `ClientInterface` in an `ICache`; a `Range` request bypasses it. Honors `Cache-Control` (`no-store`, `no-cache`, `max-age`) and `Vary` (`*` not stored); the values of `CredentialHeaders` (`DEFAULT_CREDENTIAL_HEADERS`: `Authorization`, `Cookie`, `Proxy-Authorization`) are always in the key, so a response is stored per credential; the setter replaces the list, so an API-key header is added with the defaults, and `[]` shares responses across credentials. A body over `MaxBodySize` (4 MiB; 0 for no limit) is returned, not stored; at most one byte past it is read into memory. `invalidate()`.
- **`THttpClientEventParameter`** — Request, options, response, exception for `OnBeforeSend`, `OnResponse`, `OnError`.
- **`THttpClientException`** — Base, `TNetworkException` + PSR-18 `ClientExceptionInterface`; `getRequest()` may be null.
- **`THttpNetworkException`** — PSR-18 `NetworkExceptionInterface`: no response (DNS, refused, timeout, broken transfer, invalid response).
- **`THttpRequestException`** — PSR-18 `RequestExceptionInterface`: unsupported scheme, no host, bad sink, too many redirects, unrewindable redirect body.
- **`THttpResponseException`** — Extends `THttpRequestException`; a 4xx/5xx thrown by `TRestClient` or `HttpErrors`; `getResponse()`, `getStatusCode()`, code = status.

## Handler choice

| Caller | `HANDLERS` / `ASYNC_HANDLERS` (first available) |
|---|---|
| Main fiber | `TCurlHttpHandler`, `TSocketHttpHandler`, `TStreamHttpHandler` |
| Any other fiber (including a Revolt callback) | `TCurlMultiHttpHandler`, `TSocketHttpHandler` |

An explicit `Handler` overrides the choice. Each handler class is created once per client, so a multi handle is shared by the client's requests.

## Redirects

`THttpClient::transfer()` follows `301 302 303 307 308` with a `Location`, resolved per RFC 3986 §5.2 (`resolveUri()`, `removeDotSegments()`). 303, and 301/302 of a POST, become GET (HEAD stays HEAD) without a body or `Content-Type`; 307/308 rewind and resend the body, or throw `httpclient_redirect_body_unrewindable`. A change of host, scheme, or port drops the `CredentialHeaders`: `Authorization`, `Cookie`, and `Proxy-Authorization` by default. The setter replaces the list (array or comma-separated string), so an API-key header is added as `[...THttpClient::DEFAULT_CREDENTIAL_HEADERS, 'X-Api-Key']`. A non-http(s) `Location` is returned, not followed. With redirects on, a `sink` stream or resource gets only the final body: each hop reads into its own `php://temp`, and the final body is copied to the sink (`copyBodyToSink()`); a file path sink is reopened and truncated per hop. `dyBeforeSend`/`dyAfterResponse` run once around the whole chain.

## Conventions

- A handler returns a response for every status and throws `THttpNetworkException` only when no complete response arrives. A transfer that fails or stops once `timeout` has passed throws `httpclient_timeout` in every handler; the stream wrapper's own failure message does not say it timed out, so `TStreamHttpHandler` compares the clock with the deadline, less `TIMEOUT_TOLERANCE` (50 ms) because the wrapper's timer can expire a clock tick early on Windows. A request body stream that fails to read throws `THttpNetworkException` with the stream's exception as the previous one (`createBodyReadException()`). A decoded body whose compressed stream ends early is not complete (`assertDecodingComplete()`).
- `THttpClientOption::TOKEN` cancellation throws the token's `TCancelledException`, not a client exception.
- Response bodies are written to the `sink` (default `php://temp`) and rewound; no handler returns a live socket stream.
- The tests boot PHP's built-in server through `tests/unit/IO/HttpClient/HttpServerTestTrait.php` (router `Fixtures/test-server.php`: `/echo`, `/status/{code}`, `/redirect?status=&to=`, `/redirect-loop`, `/headers`, `/cookies`, `/gzip`, `/deflate`, `/unsized`, `/large?bytes=`, `/slow?delay=`, `/stall?delay=`, `/late-close?delay=`, `/short`). `HttpHandlerConformanceTestCase` runs the shared cases against every handler. The server is single-threaded; a test proves concurrency by fiber interleaving, not by wall time. `TSocketHttpHandlerTest` reads canned responses over `TSocketStream::pair()` and runs https against an in-process TLS server.

## Minimum TLS version

| Handler | `min_tls_version` becomes |
|---|---|
| `TCurlHttpHandler`, `TCurlMultiHttpHandler` | `CURLOPT_SSLVERSION`, which cURL reads as a minimum |
| `TStreamHttpHandler`, `TSocketHttpHandler` | the `min_proto_version` option of the `ssl` stream context |

- The default is `TTlsVersion::DEFAULT_MINIMUM` (`1.2`), from `THttpClient::getMinTlsVersion()` or the handler defaults. A server that negotiates a lower version fails with `THttpNetworkException`.
- `1.0` and `1.1` reach a legacy server when the OpenSSL build and its security level still allow them.
- A value that is not a TLS version throws `TInvalidDataValueException` (`tlsversion_invalid`).
