# Web/SUMMARY.md

HTTP layer: request/response, URL routing, cookies and sessions, asset publishing (including virtual assets), application services, the JavaScript/CSS package registry, and the web UI framework (`UI/`).

## Classes

- **`THttpRequest`** — Incoming request; `ArrayAccess`/`IteratorAggregate` over GET+POST; URL parsing and service resolution; cached headers, cookies, content type. Enums: `THttpRequestUrlFormat`, `THttpRequestResolveMethod`.

- **`THttpResponse`** — Output; status, headers, cookies, content type, charset, buffering, `writeFile()`, redirects, HTML writer; `THttpResponseAdapter` for callback responses.

- **`THttpSession`** — PHP session wrapper (`ArrayAccess`); `AutoStart`, `SessionName`, `CookieMode`, `GCProbability`; custom storage via `THttpSessionHandler`; `TCacheHttpSession` stores in a cache module.

- **`THttpCookie`** / **`THttpCookieCollection`** — Cookies with `Domain`, `Path`, `Expire`, `Secure`, `HttpOnly`, `SameSite`.

- **`TAssetManager`** — Publishes files, directories, tar archives, and virtual `IPublishable` assets to the web-accessible `assets/` directory; symlink publishing, cache-busting timestamps, `Only`/`Except` filters, atomic writes. `IPublishable`/`IPublishedCapture` are the virtual-asset contracts.

- **`TUrlManager`** — Base `Get`/`Path`/`HiddenPath` URL construction and parsing.

- **`TUrlMapping`** / **`TUrlMappingPattern`** — SEF routing with named parameters, constants, and HTTP verb filtering.

- **`TUri`**, **`THttpUtility`** — URI parsing; HTML/URL encoding helpers.

Subdirectories: `Behaviors/` (`TRequestConnectionUpgrade`), `Javascripts/` (package registry and JS helpers), `Services/` (page, JSON, SOAP, feed; RPC lives in `pradosoft/prado-rpc`), `UI/`.
