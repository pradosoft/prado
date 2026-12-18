# IO/HttpClient/THttpRequestException

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpRequestException`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpRequestException.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`THttpClientException`](./THttpClientException.md)
**Implements:** `Psr\Http\Client\RequestExceptionInterface`
**Since:** 4.3.3

## Overview
The request cannot be sent or completed as given: unsupported scheme (`httpclient_scheme_unsupported`), no host (`httpclient_host_missing`), invalid sink (`httpclient_sink_invalid`), too many redirects (`httpclient_too_many_redirects`), or a 307/308 body that cannot be rewound (`httpclient_redirect_body_unrewindable`). [`THttpResponseException`](./THttpResponseException.md) extends it.

`new THttpRequestException(RequestInterface $request, string $errorMessage, mixed ...$args)`; `getRequest()` returns the non-null request.
