# IO/Http/THttpFactory

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Http](./INDEX.md) / **`THttpFactory`**

## Class Info
**Location:** `framework/IO/Http/THttpFactory.php`
**Namespace:** `Prado\IO\Http`
**Extends:** [`TStreamFactory`](../TStreamFactory.md)
**Implements:** `RequestFactoryInterface`, `ResponseFactoryInterface`, `UriFactoryInterface`
**Since:** 4.3.3

## Overview
All the PSR-17 factories in one object. Request, response, and URI factories are defined here; the stream factory methods (`createStream`, `createStreamFromFile`, `createStreamFromResource`) come from [`TStreamFactory`](../TStreamFactory.md). Pass it to any library that wants a PSR-17 factory.

```php
$factory = new THttpFactory();
$request = $factory->createRequest('GET', 'https://example.com/')
	->withBody($factory->createStream('payload'));
```

## Constants

| Constant | Default | Built by |
|---|---|---|
| `REQUEST_CLASS` | [`TRequest`](./TRequest.md) | `createRequest()` |
| `RESPONSE_CLASS` | [`TResponse`](./TResponse.md) | `createResponse()` |
| `URI_CLASS` | [`TResourceUri`](../TResourceUri.md) | `createUri()` |

Constants are read with `static::`, so a subclass overrides a constant to build its own subclass of the default.

```php
class TApiFactory extends THttpFactory
{
	public const REQUEST_CLASS = TApiRequest::class;
}
```

## Methods
- `createRequest(string $method, $uri)`: `new REQUEST_CLASS($method, $uri)`.
- `createResponse(int $code = 200, string $reasonPhrase = '')`: an empty phrase selects the standard one.
- `createUri(string $uri = '')`: `new URI_CLASS($uri)`.

## See Also
[`TStreamFactory`](../TStreamFactory.md)
