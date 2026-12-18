# IO/TResourceUri

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TResourceUri`**

## Class Info
**Location:** `framework/IO/TResourceUri.php`
**Namespace:** `Prado\IO`
**Extends:** [`Prado\TComponent`](../TComponent.md)
**Implements:** `Psr\Http\Message\UriInterface`
**Since:** 4.3.3

## Overview
An immutable, general-purpose PSR-7 URI (RFC 3986) for any resource the IO layer addresses: `file://`, `php://`, `compress.zlib://`, `tcp://`, `udp://`, `unix://`, and the HTTP URLs of [`TRequest`](./Http/INDEX.md). The short name `TUri` belongs to [`Prado\Web\TUri`](../Web/TUri.md), the web-layer URI; on PRADO 4.3.3 it is a separate `TComponent`; PRADO 4.4 makes it extend `TResourceUri`.

`new TResourceUri(string $uri = '')` parses with `parse_url()`; an unparsable URI or invalid host throws `\InvalidArgumentException` (`parseUri()` calls `createParseException()`, which a subclass overrides to throw its own exception).

## Normalization
- Scheme: lower-cased, trailing `:` or `://` stripped, validated as `ALPHA *( ALPHA / DIGIT / + / - / . )`.
- Host: lower-cased and validated as an RFC 3986 host: reg-name/IPv4 (unreserved, sub-delims, `%XX`), `[IPv6]` with an optional RFC 6874 `%25` zone ID, or `[vHEX.…]`. `@ : / ? #`, spaces, control characters, and bytes above 0x7F are refused; give an internationalized name in punycode. The host is not percent-encoded.
- Port: 0..65535, else `\InvalidArgumentException`. `getPort()` returns null when the port is unset or equals [`TUriDefaultPort::forScheme()`](./TUriDefaultPort.md) for the scheme; `getAuthority()` omits it likewise.
- User info, path, query, and fragment are percent-encoded without double-encoding existing `%XX` triplets (`filterUserInfo()`, `filterPath()`, `filterQueryOrFragment()`).
- `__toString()` recomposes the URI: `file` with an empty authority and an absolute path keeps `//` (`file:///etc/hosts`); a path gets a leading `/` under an authority; a leading `//` is collapsed without one.

## Methods
PSR-7 getters `getScheme()`, `getAuthority()`, `getUserInfo()`, `getHost()`, `getPort()`, `getPath()`, `getQuery()`, `getFragment()`; and `withScheme()`, `withUserInfo($user, $password = null)`, `withHost()`, `withPort(?int)`, `withPath()`, `withQuery()`, `withFragment()`, each returning `$this` when nothing changes and otherwise a clone with one component changed.

## Subclassing
Raw protected accessors `get/set{Scheme,UserInfo,Host,Port,Path,Query,Fragment}Direct()` hold the already-normalized values (the port without default suppression). The protected `filter*()` methods, `isValidHost()`, `parseUri()`, and `createParseException()` are the extension points.

## Gotchas
- It knows nothing of `TUrlManager` or the current request; use [`TUri`](../Web/TUri.md) for application URLs.
