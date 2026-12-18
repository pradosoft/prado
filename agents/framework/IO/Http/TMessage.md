# IO/Http/TMessage

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Http](./INDEX.md) / **`TMessage`**

## Class Info
**Location:** `framework/IO/Http/TMessage.php`
**Namespace:** `Prado\IO\Http`
**Extends:** `Prado\TComponent`
**Implements:** `Psr\Http\Message\MessageInterface`
**Since:** 4.3.3

## Overview
Abstract base of [`TRequest`](./TRequest.md) and [`TResponse`](./TResponse.md): protocol version, headers, and body of a PSR-7 message. Messages are immutable; every `with*()` returns a clone, or `$this` when nothing changes. A clone shares the body stream (as Guzzle does).

## Constants

| Constant | Value |
|---|---|
| `DEFAULT_PROTOCOL_VERSION` | `'1.1'` |

## Headers
- Names keep the case of their first use and match case-insensitively (`getHeaders()` returns them in that case, in insertion order).
- Each header is a list of strings; `getHeaderLine()` joins them with `, `. `getHeader()` of an absent name is `[]`.
- `withHeader()` replaces, `withAddedHeader()` appends to the existing name's values (keeping its case), `withoutHeader()` returns `$this` when the header is absent.
- Names must be RFC 9110 tokens. A value is a string, int, or float, or a non-empty list of them; it is trimmed of spaces and tabs and rejects CR, LF, NUL, and other control characters. A violation throws `\InvalidArgumentException`.
- `withProtocolVersion()` accepts `\d+(\.\d+)?`.

## Body
`getBody()` returns an empty [`TStream`](../TStream.md) until a body is set; `withBody()` sets any `StreamInterface`. Constructors of subclasses route a `$body` argument through `TStream::for()` (string, resource, or `StreamInterface`).

## Protected API for subclasses
- `getProtocolVersionDirect()`/`setProtocolVersionDirect()`, `getHeadersDirect()`, `getHeaderNamesDirect()` (lower name => original name), `setHeaderDirect($name, array $values, bool $first = false)` (`$first` puts it at the front, used for `Host`), `unsetHeaderDirect()`, `getBodyDirect()`/`setBodyDirect()`: uniform-access storage accessors; use them, not the private fields.
- `setHeaders(array $headers)`: replaces all headers (constructor use); same-name entries merge.
- `filterProtocolVersion()`, `filterHeaderName()`, `filterHeaderValues()`: validators that return the cleaned value or throw.

## Serialization
`_getZappableSleepProps()` omits an unset body. A set body is a live stream, so serialize a message's parts (as [`TCachedHttpClient`](../HttpClient/TCachedHttpClient.md) does), not the message.

## See Also
- [`TRequest`](./TRequest.md), [`TResponse`](./TResponse.md), [`THttpFactory`](./THttpFactory.md)
