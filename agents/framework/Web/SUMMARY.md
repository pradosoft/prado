# Web/SUMMARY.md

HTTP layer, URL routing, asset management, session handling, and all web UI components.

## Classes

- **`THttpRequest`** — Encapsulates incoming HTTP request; implements `ArrayAccess`/`IteratorAggregate` for unified GET+POST access; `getBrowser()` requires the PHP `browscap` directive and reports a configuration exception when absent; `getRawBody()` / `getParsedBody()` / `getQueryParameters()` read the request body and query string.

- **`THttpResponse`** — HTTP response output; manages status codes, headers, cookies, content type, charset, output buffering, file downloads (`writeFile()`, with byte ranges), redirects.

- **`THttpSession`** — PHP session wrapper implementing `ArrayAccess`; properties: `AutoStart`, `SessionName`, `CookieMode`, `GCProbability`; supports custom storage via `THttpSessionHandler`.

- **`TAssetManager`** — Publishes private framework and application assets to a web-accessible directory; symlink publication tolerates a destination created concurrently and rethrows only when it remains absent.

- **`TAssetBundleManager`** — Registry of asset bundles; imports the script and style packages, loads plugin bundles (`fxLoadAssetBundles`) and configured overrides, resolves requirements depth-first, and publishes shared folders with one filter set.

- **`TAssetBundle`** / **`TAssetBundleFile`** / **`TAssetPosition`** — A named set of scripts and stylesheets with `Folder` or `BaseUrl`, `Requires`, `Position`, and filters; one file with `Path`, `Integrity`, `Async`, `Defer`, `Media`; the `Head` and `Form` script positions.

- **`TUrlManager`** — Base URL manager; constructs URLs in `Get`, `Path`, and `HiddenPath` formats; parses incoming URLs into GET variables.

- **`TUrlMapping`** — Advanced SEF URL routing with regex-based patterns (`TUrlMappingPattern`), named parameter extraction, and query string matching.

- **`THtmlToText`** — Converts HTML to readable plain text with `convert()`.

- **`TUri`** — URI parsing and construction (scheme, host, port, path, query string).

- **`THttpCookie`** / **`THttpCookieCollection`** — Cookie objects with `Domain`, `Path`, `ExpireTime`, `HttpOnly`, `SameSite` attributes.
