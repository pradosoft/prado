# IO/HttpClient/THttpClientException

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpClientException`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpClientException.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`TNetworkException`](../../Exceptions/TNetworkException.md)
**Implements:** `Psr\Http\Client\ClientExceptionInterface`
**Since:** 4.3.3

## Overview
The PSR-18 base of every [`THttpClient`](./THttpClient.md) failure. The client throws a subclass; `THttpClientException` itself is thrown for `httpclient_transport_required` (no usable handler).

| Exception | Failure |
|---|---|
| [`THttpNetworkException`](./THttpNetworkException.md) | No response: DNS failure, refused connection, timeout, broken or invalid transfer. |
| [`THttpRequestException`](./THttpRequestException.md) | The request cannot be sent or completed: unsupported scheme, no host, bad sink, too many redirects, unrewindable redirect body. |
| [`THttpResponseException`](./THttpResponseException.md) | A 4xx/5xx response, when `HttpErrors` is true. Extends `THttpRequestException`. |

`getRequest(): ?RequestInterface` is null when no request is attached (the subclasses narrow it to non-null). Protected `getRequestDirect()`/`setRequestDirect()` store it. Error messages are codes in `framework/Exceptions/messages/messages.txt` (`httpclient_*`).
