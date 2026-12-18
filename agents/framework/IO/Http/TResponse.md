# IO/Http/TResponse

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Http](./INDEX.md) / **`TResponse`**

## Class Info
**Location:** `framework/IO/Http/TResponse.php`
**Namespace:** `Prado\IO\Http`
**Extends:** [`TMessage`](./TMessage.md)
**Implements:** `Psr\Http\Message\ResponseInterface`
**Since:** 4.3.3

## Overview
A PSR-7 response: status code, reason phrase, headers, and body. [`THttpClient`](../HttpClient/THttpClient.md) returns one for every status.

## Constants

| Constant | Value |
|---|---|
| `DEFAULT_STATUS` | `200` |
| `REASON_PHRASES` | IANA status => phrase table (100-511) |

## Constructor
`new TResponse(int $status = 200, array $headers = [], mixed $body = null, string $version = '1.1', ?string $reason = null)`

- The status must be 100-599, else `\InvalidArgumentException`.
- A `null` `$reason` takes the standard phrase (`''` for an unknown status); a given reason must contain only visible characters, space, or tab.
- `$body` goes through `TStream::for()`; `null` and `''` leave the body empty.

## Methods
- `getStatusCode()`, `getReasonPhrase()`.
- `withStatus(int $code, string $reasonPhrase = '')`: an empty phrase takes the standard one for the new code. Always returns a clone.
- `static getStandardReasonPhrase(int $status): string` — looks the status up in `static::REASON_PHRASES`, so a subclass can override the table.
- Range predicates: `isInformational()` (1xx), `isSuccess()` (2xx), `isRedirect()` (3xx), `isClientError()` (4xx), `isServerError()` (5xx).

Protected: `get/setStatusCodeDirect()`, `get/setReasonPhraseDirect()`, `filterStatusCode()`, `filterReasonPhrase()`.

## See Also
[`TMessage`](./TMessage.md), [`TRequest`](./TRequest.md), [`THttpFactory`](./THttpFactory.md), [`THttpResponseException`](../HttpClient/THttpResponseException.md)
