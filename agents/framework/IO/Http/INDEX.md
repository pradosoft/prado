# IO/Http/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`Http`**

## Purpose

PSR-7 HTTP messages and the PSR-17 factory (`Prado\IO\Http`). The messages are immutable and are not tied to the client: [`THttpClient`](../HttpClient/THttpClient.md) sends and returns them, and server-side code can build them. The URI is [`TResourceUri`](../TResourceUri.md) and the body is a [`TStream`](../TStream.md). **Since 4.3.3.**

## Classes

| Class | Role |
|---|---|
| [`TMessage`](./TMessage.md) | Abstract PSR-7 `MessageInterface`: protocol version, headers, body. |
| [`TRequest`](./TRequest.md) | PSR-7 `RequestInterface`: method, URI, request target, `Host` handling. |
| [`TResponse`](./TResponse.md) | PSR-7 `ResponseInterface`: status, reason phrase (`REASON_PHRASES`), range predicates. |
| [`THttpFactory`](./THttpFactory.md) | PSR-17 request, response, URI, and stream factories in one object; extends [`TStreamFactory`](../TStreamFactory.md). |

Related: [`TStream`](../TStream.md) (message bodies), [`TResourceUri`](../TResourceUri.md) (the URI), [`THttpClient`](../HttpClient/INDEX.md).

## Conventions

- Every `with*()` returns a clone, or `$this` when nothing changes. A clone shares the body stream, as in Guzzle.
- Invalid input throws `\InvalidArgumentException`, as PSR-7 requires.
- A body passed to a constructor goes through `TStream::for()`: a string, a resource, or a `StreamInterface`. `null` and `''` leave the body empty.
- `TMessage::_getZappableSleepProps()` omits an unset body; a set body is a live stream, so serialize a message's parts, as [`TCachedHttpClient`](../HttpClient/TCachedHttpClient.md) does, not the message.
