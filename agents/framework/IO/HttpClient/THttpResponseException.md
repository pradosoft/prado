# IO/HttpClient/THttpResponseException

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpResponseException`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpResponseException.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** [`THttpRequestException`](./THttpRequestException.md)
**Since:** 4.3.3

## Overview
Reports a 4xx/5xx response as an error. A [`THttpClient`](./THttpClient.md) returns such a response unless `HttpErrors` (or the `HTTP_ERRORS` option) is true; layers built on the client may throw it too. The exception code is the status code.

`new THttpResponseException(RequestInterface $request, ResponseInterface $response, string $errorMessage = 'httpclient_http_error', mixed ...$args)` — the message is "HTTP error response: {status} {reason}."

- `getResponse(): ResponseInterface`
- `getStatusCode(): int`

```php
try {
	$response = $client->request('GET', 'items', [THttpClientOption::HTTP_ERRORS => true]);
} catch (THttpResponseException $e) {
	$status = $e->getStatusCode();
	$body = (string) $e->getResponse()->getBody();
}
```
