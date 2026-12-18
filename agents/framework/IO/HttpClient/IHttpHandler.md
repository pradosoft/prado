# IO/HttpClient/IHttpHandler

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`IHttpHandler`**

## Class Info
**Location:** `framework/IO/HttpClient/IHttpHandler.php`
**Namespace:** `Prado\IO\HttpClient`
**Type:** interface
**Since:** 4.3.3

## Overview
The transport under a [`THttpClient`](./THttpClient.md): sends one request and returns its response for every status code. A handler sends exactly the request it is given and follows no redirect; the client handles redirects, default headers, and behaviors. The `$options` keys are the [`THttpClientOption`](./THttpClientOption.md) constants.

## Methods
- `public static getIsAvailable(): bool` — whether the handler can run on this PHP (extension loaded, ini flag on).
- `handle(RequestInterface $request, array $options = []): ResponseInterface`
  - `@throws` [`THttpNetworkException`](./THttpNetworkException.md) when no response arrives; [`THttpRequestException`](./THttpRequestException.md) when the request cannot be sent; `TCancelledException` when the `TOKEN` is cancelled.

## Implementations
[`THttpHandler`](./THttpHandler.md) (abstract base), [`TCurlHttpHandler`](./TCurlHttpHandler.md), [`TStreamHttpHandler`](./TStreamHttpHandler.md). PRADO 4.4 adds the asynchronous `IAsyncHttpHandler`.
