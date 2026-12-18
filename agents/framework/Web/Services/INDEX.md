# Web/Services/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`Services`**

## Purpose

Application services for the Prado framework. Each service handles a different type of response. Services are registered in `application.xml` and activated by [TApplication](../../TApplication.md) based on the incoming request.

## Classes

- **[TPageService](TPageService.md)** — Primary service serving `.page` template-based web pages. Discovers page classes from `BasePath`, lazily loads them, handles directory-level `config.xml` authorization rules, and runs the full [TPage](../UI/TPage.md) lifecycle. Requires [TTemplateManager](../UI/TTemplateManager.md) and [TThemeManager](../UI/TThemeManager.md) modules. `onPreRunPage` gives modules access to the `TPage` lifecycle before it starts.

- **[TJsonService](TJsonService.md)** — Returns JSON-formatted responses. Configures named JSON response handlers; each handler is a [TJsonResponse](TJsonResponse.md) subclass whose `getJsonContent()` produces the JSON payload.

- **[TSoapService](TSoapService.md)** — SOAP/WSDL service. Auto-generates WSDL from provider classes using reflection on `@soapmethod` PHPDoc annotations. Requires PHP's `soap` extension. Supports session persistence. Each configured server is a [TSoapServer](TSoapServer.md), which wraps PHP's `SoapServer`, owns the provider, URIs, and WSDL, and turns provider exceptions into SOAP faults without leaking internals outside Debug mode.

- **[TFeedService](TFeedService.md)** — RSS/Atom feed generation. Delegates to content provider classes that implement [IFeedContentProvider](IFeedContentProvider.md). Feeds are configured by ID under a `feeds` key (PHP) or `<feed id>` elements (XML).

- **[TPageConfiguration](TPageConfiguration.md)** — Parses per-directory `config.xml`/`config.php` files for page-level module loading, authorization rules, and default property values.

The RPC service and protocols (`TRpcService`, JSON-RPC, XML-RPC) and the RPC clients have moved to the external `pradosoft/prado-rpc` package; the `Prado\Web\Services` namespace no longer contains them.

## Conventions

- **Service activation** — [THttpRequest](../THttpRequest.md) determines which service to activate based on URL parameters or path patterns. The service ID matches the `id` attribute in `application.xml`.
- **TPageService is the default** — Most applications use only `TPageService`; other services are opt-in.
- **Service configuration** — Services register under `<services>` (PHP: `'services'`), not `<modules>`; each service reads its own children (`<json>`, `<soap>`, `<feed>`) or array keys (`json`, `soap`, `feeds`).
- **SOAP `@soapmethod`** — PHP methods on the provider class must have this annotation for WSDL auto-generation. Strict PHPDoc (`@param`, `@return` with types) is required for accurate WSDL.
