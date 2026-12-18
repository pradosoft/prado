# Web/THttpSessionCookieMode

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpSessionCookieMode`**

## Class Info
**Location:** `framework/Web/THttpSessionCookieMode.php`
**Namespace:** `Prado\Web`

## Overview
THttpSessionCookieMode defines the enumerable type for session cookie storage methods. It controls how the session ID is stored and transmitted via cookies.

## Key Properties/Methods

- `None` - Not using cookies for the session ID (`@deprecated 4.3.1`; disabling `session.use_only_cookies` is deprecated since PHP 8.4)
- `Allow` - Using cookies for the session ID, with other transports still allowed (`@deprecated 4.3.1`, same reason)
- `Only` - Using cookies only for the session ID; the supported value on PHP 8.4+

The class extends `\Prado\TEnumerable` and has existed since 3.0.4. `THttpSession::getCookieMode()` derives the value from the `session.use_cookies` and `session.use_only_cookies` INI settings (`None` if `use_cookies` is `0`, else `Allow` if `use_only_cookies` is `0`, else `Only`); its doc block says "Defaults to Allow", but the effective default follows the PHP INI (see [THttpSession](./THttpSession.md)).

## See Also

- [THttpSession](./THttpSession.md)
