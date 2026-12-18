# Web/Services/SUMMARY.md

Application services handling different response types; registered in `application.xml` and activated by `TApplication` based on incoming request.

## Classes

- **`TPageService`** — Primary service serving `.page` template-based web pages; discovers page classes from `BasePath`; runs full `TPage` lifecycle; raises `onPreRunPage`.

- **`TJsonService`** — Returns JSON-formatted responses; configures named JSON response handlers (`TJsonResponse`).

- **`TSoapService`** — SOAP/WSDL service; auto-generates WSDL from provider classes using `@soapmethod` PHPDoc annotations; each server is a `TSoapServer`.

- **`TFeedService`** — RSS/Atom feed generation; delegates to `IFeedContentProvider` classes.

- **`TPageConfiguration`** — Parses per-directory `config.xml`/`config.php` files for page-level module loading, authorization rules.

The RPC service, protocols, and clients have moved to the external `pradosoft/prado-rpc` package.
