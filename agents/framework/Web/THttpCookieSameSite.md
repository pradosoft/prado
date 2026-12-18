# Web/THttpCookieSameSite

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpCookieSameSite`**

## Class Info
**Location:** `framework/Web/THttpCookieSameSite.php`
**Namespace:** `Prado\Web`

## Overview
THttpCookieSameSite defines the enumerable type for the SameSite cookie attribute. This attribute mitigates CSRF attacks by controlling when cookies are sent with cross-site requests. Requires PHP 7.3.0+ (PRADO 4.3 requires PHP 8.1 anyway). It extends `\Prado\TEnumerable` and has existed since 4.1.2; it is the value type of `THttpCookie::SameSite`.

## Constants

- `Lax` - Cookies sent with top-level navigations and GET requests from third-party sites
- `Strict` - Cookies sent only in first-party context, never with third-party requests
- `None` - Cookies sent in all contexts, including cross-site requests (browsers require the `Secure` flag with it)

## See Also

- [THttpCookie](./THttpCookie.md)
