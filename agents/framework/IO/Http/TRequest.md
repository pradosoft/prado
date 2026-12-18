# IO/Http/TRequest

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Http](./INDEX.md) / **`TRequest`**

## Class Info
**Location:** `framework/IO/Http/TRequest.php`
**Namespace:** `Prado\IO\Http`
**Extends:** [`TMessage`](./TMessage.md)
**Implements:** `Psr\Http\Message\RequestInterface`
**Since:** 4.3.3

## Overview
A PSR-7 request: method, URI, request target, plus the [`TMessage`](./TMessage.md) headers and body.

```php
$request = new TRequest('POST', 'https://example.com/api?x=1', ['Accept' => 'application/json'], '{"a":1}');
```

## Constructor
`new TRequest(string $method, string|UriInterface $uri, array $headers = [], mixed $body = null, string $version = '1.1')`

- A string `$uri` becomes a [`TResourceUri`](../TResourceUri.md); a `UriInterface` is kept as is.
- `Host` is derived from the URI (`host[:port]`) unless `$headers` has one, and is placed first in the header list.
- `$body` goes through `TStream::for()`; `null` and `''` leave the body empty.
- An invalid method, header, or version throws `\InvalidArgumentException`.

## Methods
- `getMethod()`/`withMethod()`: the method keeps its case; it must be an RFC 9110 token.
- `getUri()`/`withUri(UriInterface $uri, bool $preserveHost = false)`: replaces `Host` from the new URI unless `$preserveHost` is true and a `Host` already exists. An empty URI host leaves `Host` untouched.
- `getRequestTarget()`: the origin form (`/path?query`, `/` for an empty path) until `withRequestTarget()` sets an explicit target (e.g. `*`, absolute form). A target with whitespace throws.

Protected: `getMethodDirect()`/`setMethodDirect()`, `getUriDirect()`/`setUriDirect()`, `getRequestTargetDirect()`/`setRequestTargetDirect()`, `updateHostFromUri()`, `filterMethod()`.

## See Also
[`TMessage`](./TMessage.md), [`TResponse`](./TResponse.md), [`THttpFactory`](./THttpFactory.md), [`THttpClient`](../HttpClient/THttpClient.md)
