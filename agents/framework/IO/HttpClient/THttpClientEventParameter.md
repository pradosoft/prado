# IO/HttpClient/THttpClientEventParameter

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`THttpClientEventParameter`**

## Class Info
**Location:** `framework/IO/HttpClient/THttpClientEventParameter.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** `Prado\TEventParameter`
**Since:** 4.3.3

## Overview
Carries a request and its outcome to the `OnBeforeSend`, `OnResponse`, and `OnError` events of [`THttpClient`](./THttpClient.md).

`new THttpClientEventParameter(RequestInterface $request, array $options = [], ?ResponseInterface $response = null, ?\Throwable $exception = null)`

| Event | `getResponse()` | `getException()` |
|---|---|---|
| `OnBeforeSend` | null | null |
| `OnResponse` | the final response | null |
| `OnError` | null | the exception |

`getRequest()` and `getOptions()` (the merged [`THttpClientOption`](./THttpClientOption.md) options) are always set. The request is the one after `dyBeforeSend` and default headers, before any redirect.
