# Web/INDEX.md

### Directories
[framework](../INDEX.md) / **`Web`**

## Purpose

The HTTP layer of the Prado framework: request and response objects, URL construction and routing, cookies and sessions, publishing of private files as web-accessible assets (including generated "virtual" assets), the application services that answer requests, the JavaScript/CSS package registry, and, in `UI/`, the page and control framework.

## Subdirectories

| Directory | Purpose |
|---|---|
| [Behaviors/](Behaviors/INDEX.md) | `TRequestConnectionUpgrade` — maps the `Upgrade` header (e.g. `websocket`) into URL parameters for service selection |
| [Javascripts/](Javascripts/INDEX.md) | JS/CSS package registry (`packages.php`, `css-packages.php`) consumed by `TClientScriptManager`, the JavaScript sources under `source/prado/`, and the PHP helpers `TJavaScript`, `TJavaScriptAsset`, `TJavaScriptLiteral`, `TJavaScriptString`. Register packages via `TClientScriptManager::registerPackage()`; never reference JS files directly |
| [Services/](Services/INDEX.md) | `TPageService`, `TJsonService`, `TSoapService`, `TFeedService` and their helpers. The RPC service and clients have moved to the external `pradosoft/prado-rpc` package |
| [UI/](UI/INDEX.md) | Pages, controls, templates, themes, client scripts, and validators |

## Request and Response

- **[THttpRequest](THttpRequest.md)** — Incoming request. `ArrayAccess`/`IteratorAggregate` over merged GET+POST. Parses the URL through the [TUrlManager](TUrlManager.md) module and resolves the service (`resolveRequest()`, `onResolveRequest`, `THttpRequestResolveMethod`). Exposes headers (cached per instance), cookies, content type, secure-connection and path-info state. Enumerations: [THttpRequestUrlFormat](THttpRequestUrlFormat.md) (`Get`, `Path`, `HiddenPath`), [THttpRequestResolveMethod](THttpRequestResolveMethod.md); event parameter [THttpRequestParameter](THttpRequestParameter.md). Lazily loads the URL manager.
- **[THttpResponse](THttpResponse.md)** — Output. Status code and reason (`getHttpHeaderSent()` reports when it is fixed), headers, cookies, content type and charset, output buffering, `writeFile()` downloads, redirects, and the HTML writer. [THttpResponseAdapter](THttpResponseAdapter.md) lets callback (AJAX) responses override flushing, redirects, and writers.
- **[THttpUtility](THttpUtility.md)** — Static HTML/URL encode and decode helpers.
- **[TUri](TUri.md)** — URI parsing and construction.

## Cookies and Sessions

- **[THttpCookie](THttpCookie.md)** / **[THttpCookieCollection](THttpCookieCollection.md)** — A cookie (`Domain`, `Path`, `Expire`, `Secure`, `HttpOnly`, `SameSite` with [THttpCookieSameSite](THttpCookieSameSite.md)) and the request/response cookie list.
- **[THttpSession](THttpSession.md)** — PHP session wrapper with `ArrayAccess`; `AutoStart`, `SessionName`, `GCProbability`, `Timeout`, `CookieMode` ([THttpSessionCookieMode](THttpSessionCookieMode.md)), and custom storage through [THttpSessionHandler](THttpSessionHandler.md). [TCacheHttpSession](TCacheHttpSession.md) stores session data in a cache module; [TSessionIterator](TSessionIterator.md) iterates it.

## URL Management

- **[TUrlManager](TUrlManager.md)** — Default `Get`/`Path`/`HiddenPath` URL construction and parsing. The URL format is a `THttpRequest` property.
- **[TUrlMapping](TUrlMapping.md)** — SEF routing with [TUrlMappingPattern](TUrlMappingPattern.md) objects (named parameters, constants, HTTP verb filtering, optional secure-connection prefixing via [TUrlMappingPatternSecureConnection](TUrlMappingPatternSecureConnection.md)); patterns come from the module configuration or a `ConfigFile`.

## Asset Publishing

- **[TAssetManager](TAssetManager.md)** — Publishes private files and directories to the web-accessible `assets/` directory and returns URLs: timestamp or completion-marker freshness, symbolic-link publishing, cache-busting timestamps, gitignore-style `Only`/`Except` filters, atomic writes, tar publishing, and `AssetMap` lookups. Also publishes virtual assets that generate their own content:
  - **[IPublishable](IPublishable.md)** — an object that names its own published path and writes its own content.
  - **[IPublishedCapture](IPublishedCapture.md)** — an `IPublishable` that is handed back its published path and URL.

## Key Patterns

- **Lazy TUrlManager init** — The URL manager is loaded on first URL construction or request parse; do not assume it exists before `TApplication::onBeginRequest`.
- **Publish once, use the URL** — `TAssetManager::publish()` returns the URL and caches by path and options; `getPublishedPath()`/`getPublishedUrl()` only compute locations and throw for a missing path.
- **THttpResponse buffering** — Output is buffered; `flush()` sends it. The page lifecycle flushes automatically.
- **Session lazy start** — `THttpSession` does not start PHP's session until `open()` is called or a value is accessed; `AutoStart=true` starts it eagerly.
- **Services are not modules** — Services register under `<services>`; see [Services/](Services/INDEX.md).
