# IO/HttpClient/THttpNetworkException

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpNetworkException`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpNetworkException.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`THttpClientException`](./THttpClientException.md)
**Implements:** `Psr\Http\Client\NetworkExceptionInterface`
**Since:** 4.3.3

## Overview
The request was not answered because of a network failure: DNS failure, refused connection, timeout (`httpclient_timeout`), a transfer that broke or ended early (`httpclient_transport_error`, `httpclient_response_incomplete`), an invalid status line (`httpclient_invalid_response`), or an undecodable body (`httpclient_decode_failed`).

`new THttpNetworkException(RequestInterface $request, string $errorMessage, mixed ...$args)` — `$args` are the message arguments; a trailing `Throwable` is the previous exception. `getRequest()` returns the non-null request.

```php
try {
	$response = $client->sendRequest($request);
} catch (THttpNetworkException $e) {
	$failed = $e->getRequest();
}
```
