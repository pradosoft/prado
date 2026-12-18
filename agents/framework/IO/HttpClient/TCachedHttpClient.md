# IO/HttpClient/TCachedHttpClient

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [HttpClient](./INDEX.md) / **`TCachedHttpClient`**

## Class Info
**Location:** `framework/IO/HttpClient/TCachedHttpClient.php`
**Namespace:** `Prado\IO\HttpClient`
**Extends:** `Prado\TComponent`
**Implements:** `Psr\Http\Client\ClientInterface`
**Since:** 4.3.3

## Overview
PSR-18 decorator that caches the responses of any other PSR-18 client in an `ICache`, as a private cache.

```php
$client = new TCachedHttpClient(new THttpClient(), $application->getCache(), 300);
```

`new TCachedHttpClient(ClientInterface $inner, ICache $cache, int $ttl = 300)`; read-only `getInner()`, `getCache()`, `getTtl()`.

## Constants
| Constant | Value |
|---|---|
| `DEFAULT_CREDENTIAL_HEADERS` | `['Authorization', 'Cookie', 'Proxy-Authorization']` |
| `DEFAULT_MAX_BODY_SIZE` | `4194304` (4 MiB) |

## Properties
- `MaxBodySize` (int, default 4 MiB; 0 = no limit, negative is 0): a longer body is returned, not stored. At most one byte past it is read; a longer body is returned from its start (an unseekable body is first copied to `php://temp`).
- `CredentialHeaders` (string[] or comma-separated string): request headers whose values always enter the cache key, so responses are never shared across credentials. The list replaces the default; `[]` shares across credentials.

## Caching rules

| Case | Result |
|---|---|
| Method other than GET/HEAD; request `Cache-Control: no-store`/`no-cache`; request with `Range` | Sent to the inner client; nothing stored. |
| Status not 2xx, or 206 | Returned; not stored. |
| Response `Cache-Control: no-store`/`no-cache`, or `Vary: *` | Returned; not stored. |
| Response `max-age` | Stored for the lesser of it and `Ttl`; `max-age=0` is not stored. |

Key: `httpclient:<METHOD>:<sha1(uri)>` holds the sorted `Vary` names (stored for `Ttl`); the response entry is under that key plus a hash of the request header values named by `Vary` and `CredentialHeaders`. The entry is an array (status, reason, version, headers, body string), so a hit gets a new body stream. `invalidate(string $method, string $uri)` deletes the base key, which orphans every variant.

Protected: `getStorableTtl()`, `hasDirective()`, `getVaryNames()`, `getBaseKey()`, `getVariantKey()`, `bufferBody()`, `readBody()`, `createResponse()`.
