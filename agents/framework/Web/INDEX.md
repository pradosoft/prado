# Web/INDEX.md

### Directories
[framework](../INDEX.md) / **`Web`**

## Purpose

HTTP layer, URL routing, asset management, session handling, and all web UI components for the Prado framework.

## Subdirectories

| Directory | Purpose |
|---|---|
| [Behaviors/](Behaviors/INDEX.md) | `TRequestConnectionUpgrade` — adds the `Upgrade` header's protocols (e.g., `websocket`) to the URL parameters for service selection |
| [Javascripts/](Javascripts/INDEX.md) | JS/CSS package registry and asset utilities. PHP classes: `TJavaScript`, `TJavaScriptAsset`, `TJavaScriptLiteral`, `TJavaScriptString`, `TStyleSheetHelper` (style nonce and SRI), `TStyleSheetInliner`. Package manifests: `packages.php` (JS) and `css-packages.php` (CSS) consumed by `TClientScriptManager`. Source packages include: prado core, ajax/callbacks, validator, datepicker, colorpicker, ratings, accordion, tabpanel, slider, keyboard, htmlarea (v3/v4 and v5+), activefileupload. External packages: jQuery, jQuery UI, TinyMCE, HighlightJS, Clipboard. Always register packages via `TClientScriptManager::registerPackage()` — never reference JS files directly. Use `TJavaScriptLiteral` for raw JS expressions and `TJavaScript::quoteJsLiteral()` for safe PHP→JS encoding. |
| HttpHeaders/ | Typed response headers (`THttpHeadersManager`, `THttpHeaderCsp`, `THttpHeaderHsts`, `THttpHeaderRange`, ...) and [`TCorsModule`](HttpHeaders/TCorsModule.md), the application-wide CORS module: `AllowOrigin` (`*` or an allow-list echoed with `Vary: Origin`), `AllowCredentials` (rejected with `*`), `ExposeHeaders`, `PathPrefix`, preflight answered with `204` from `onBeginRequest` |
| [Services/](Services/INDEX.md) | `TPageService`, `TJsonService`, `TSoapService`, `TFeedService`, `TCspReportingService`, and [`Rest/`](Services/Rest/INDEX.md) (`TRestService` JSON API) |
| [UI/](UI/INDEX.md) | All UI controls: `TControl`, `TPage`, `TTemplateControl`, `TTemplate`, `TDocumentPage`, theming/skins, client scripts |

## Top-Level Classes

- **[THttpRequest](THttpRequest.md)** — Encapsulates the incoming HTTP request. Implements `ArrayAccess`/`IteratorAggregate` for unified GET+POST access. Manages URL parsing, path-info extraction, service routing, and cookie access. Lazily loads `TUrlManager`. Properties: `RequestType`, `Url`, `ServerPort`, `IsSecureConnection`, `PathInfo`. Without `REQUEST_URI`, as under the command line, the request URI and the application URL are the `SCRIPT_NAME` file path as a URL path (`getScriptUrl()`). Issues and checks the CSRF token (`getCsrfToken()`, `validateCsrfToken()`); the secret lives in the signed `PRADO_CSRF` cookie, or in the session when `EnableCsrfCookie` is false. Reads the request body once (`getRawBody()`) and decodes it by media type (`getParsedBody()`: JSON and `+json`, form-encoded on any verb, multipart); `getQueryParameters()` is `$_GET` alone.

- **[THttpResponse](THttpResponse.md)** — HTTP response output. Manages status codes, headers, cookies, content type, charset, output buffering, file downloads (`writeFile()`, with byte-range `206`/`416` serving; contiguous ranges merge), and redirects. Extended by `THttpResponseAdapter` for callback/AJAX responses.

- **[THttpSession](THttpSession.md)** — PHP session wrapper implementing `ArrayAccess`. Properties: `AutoStart`, `SessionName`, `CookieMode`, `GCProbability`. Supports custom storage via `THttpSessionHandler`. The session cookie is always HttpOnly unless `Cookie.HttpOnly="false"`; a configured `Cookie` keeps php.ini's Secure/HttpOnly when on.

- **[TAssetManager](TAssetManager.md)** — Publishes private `framework/` and application assets to a web-accessible `assets/` directory. Uses timestamp-based caching. Handles recursive directory publishing and TAR extraction. Access via `$app->getAssetManager()`.

- **[TAssetBundleManager](TAssetBundleManager.md)** / **[TAssetBundle](TAssetBundle.md)** / **[TAssetBundleFile](TAssetBundleFile.md)** / **[TAssetPosition](TAssetPosition.md)** — Asset bundles: named sets of scripts and stylesheets with requirements, registered by ID. The manager imports the script and style packages, takes plugin bundles through `fxLoadAssetBundles`, and applies application overrides. @since 4.4.0. Overview: [asset-bundles](asset-bundles.md).

- **[TUrlManager](TUrlManager.md)** — Base URL manager. Constructs URLs in `Get`, `Path`, and `HiddenPath` formats. Parses incoming URLs into GET variables.

- **[TUrlMapping](TUrlMapping.md)** — Advanced SEF (Search Engine Friendly) URL routing. Defines regex-based patterns (`TUrlMappingPattern`) with named parameter extraction and optional secure-connection enforcement. Patterns match the PATH_INFO, and, through `UrlMatchMode` or `query` constraints, the query string.

- **[THtmlToText](THtmlToText.md)** — Converts HTML to readable plain text (`convert()`): line breaks, list items, link targets, and image alternate text; hidden and non-text elements are dropped. @since 4.4.0

- **[TUri](TUri.md)** — URI parsing and construction (scheme, host, port, path, query string).

- **[THttpCookie](THttpCookie.md)** / **[THttpCookieCollection](THttpCookieCollection.md)** — Cookie objects with `Domain`, `Path`, `ExpireTime`, `HttpOnly` (default true), `SameSite` (default Lax) attributes.

## Key Patterns

- **Lazy TUrlManager init** — URL manager is loaded on first URL construction or request parse; don't assume it's available before `TApplication::onBeginRequest`.
- **TAssetManager path publishing** — Publish a directory once; the manager caches decisions by timestamp. Call `$assetMgr->getPublishedPath($dir)` to get the public URL.
- **Asset bundles** — Register scripts and stylesheets by bundle ID with `$cs->registerBundle($id)`; requirements load first. Define and override bundles in `TAssetBundleManager` configuration. Every script and style package is a bundle: [asset-bundles](asset-bundles.md).
- **THttpResponse buffering** — Output is buffered; call `flush()` to send to client. The page lifecycle does this automatically.
- **Byte ranges** — `writeFile()` serves one merged span; disjoint ranges get the full file unless a `dyWriteFile` handoff lets the web server serve them. Multipart research and plan: [multipart-byteranges](multipart-byteranges.md).
- **Session lazy start** — `THttpSession` does not start PHP's session until `open()` is called or a value is accessed. Set `AutoStart=true` in config to start eagerly.
