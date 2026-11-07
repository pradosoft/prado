# Web/Javascripts/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`Javascripts`**

## Purpose

Client-side JavaScript/CSS package registry and asset utilities for the Prado web layer. Defines the package dependency graph consumed by [TClientScriptManager](../UI/TClientScriptManager.md) and provides PHP-side helpers for rendering script/style tags.

## PHP Classes

- **[TJavaScript](TJavaScript.md)** — Static utility class. Methods:
  - `renderScriptFile($url)` — renders a `<script src="...">` tag with the CSP nonce and, for a remote URL, its registered integrity.
  - `renderScriptBlock($code)` — renders an inline `<script>` block.
  - `encode($value)` — renders a PHP value as a JavaScript literal; a `TJavaScriptLiteral` passes through unchanged.
  - `quoteJsLiteral($value)` — marks a value as raw JavaScript (`TJavaScriptLiteral`) so `encode()` does not quote it.
  - `jsonEncode($value, $options)` — `json_encode()` with `JSON_THROW_ON_ERROR`; strings in a non-UTF-8 application charset are transcoded to UTF-8 first.
  - `minify($code)` — minifies JavaScript with the `IMinifier` of `setMinifier()`, `TJavaScriptMinifier` by default. @since 4.4.0

- **[TStyleSheetHelper](TStyleSheetHelper.md)** — Static utility for `<style>` blocks and `<link rel="stylesheet">` tags: the CSP nonce (the script nonce), a stylesheet SRI registry, and `RequireStyleIntegrity`; `minify($css)` with the `IMinifier` of `setMinifier()`, `TStyleSheetMinifier` by default. The stylesheet counterpart of `TJavaScript`. @since 4.4.0

- **[IMinifier](IMinifier.md)** — The minifier seam, `minify(string): string`. **[TJavaScriptMinifier](TJavaScriptMinifier.md)** wraps JSMin; **[TStyleSheetMinifier](TStyleSheetMinifier.md)** is the dependency-free CSS minifier. @since 4.4.0

- **[TStyleSheetInliner](TStyleSheetInliner.md)** — Copies the rules of a document's `<style>` elements into the style attributes of the matching elements, in cascade order, for readers that drop `<style>`. `TDocumentPage.InlineStyles` uses it. @since 4.4.0

- **[TJavaScriptAsset](TJavaScriptAsset.md)** — A script URL with `Async` and `Integrity`; renders its own `<script>` tag. [TClientScriptManager](../UI/TClientScriptManager.md) passes these to `TJavaScript::renderScriptFile()`.

- **[TJavaScriptLiteral](TJavaScriptLiteral.md)** — Wraps a raw JavaScript expression that should **not** be quoted when embedded in a JS context (e.g., a callback function reference). Distinguishes literal code from string values in `quoteJsLiteral()`.

- **[TJavaScriptString](TJavaScriptString.md)** — Wraps a string value that **should** be quoted as a JS string literal.

## Package Manifests

- **`packages.php`** — Returns an associative array declaring all JS packages and their dependencies:
  ```php
  'prado'       => [...source files...],
  'validator'   => [...],
  'ajax'        => [...],
  // etc.
  ```
  [TClientScriptManager](../UI/TClientScriptManager.md) uses this to resolve and publish packages in dependency order.

- **`css-packages.php`** — Same structure for CSS packages (jQuery UI themes and component styles).

## JavaScript Source (`source/prado/`)

The stylesheets beside these scripts, `datepicker/default.css` and
`colorpicker/default.css`, follow the `color-scheme` the application declares,
through `light-dark()` and the `Canvas` system color. See
[WebControls/assets/INDEX.md](../UI/WebControls/assets/INDEX.md) for the contract.

| Package | File(s) | Purpose |
|---|---|---|
| `prado` | `prado.js`, `controls/controls.js`, `controls/browser.js` | Framework core, jQuery OOP layer, behaviors, events; `Prado.Browser` (title, app badge, vibration, permission state, visibility, online) and `Prado.Notification` (Notification API permission and show, click raises a callback) (4.4.0) |
| `ajax` | `ajax3.js`, `activecontrols3.js` | Callback/postback AJAX system |
| `validator` | `validator/validation3.js` | Client-side form validation |
| `datepicker` | `datepicker/datepicker.js` | Calendar date picker widget |
| `colorpicker` | `colorpicker/colorpicker.js` | HSB color picker widget |
| `ratings` | `ratings/ratings.js` | Star/block ratings widget |
| `htmlarea` | `controls/htmlarea.js` | TinyMCE v3/v4 rich text editor integration |
| `htmlarea5` | `controls/htmlarea5.js` | TinyMCE v5+ integration |
| `inlineeditor` | `inlineeditor.js` | Inline content editing |
| `activedatepicker` | `activedatepicker.js` | AJAX-enhanced date picker |
| `activefileupload` | `activefileupload.js` | AJAX file upload with progress |
| `keyboard` | `controls/keyboard.js` | Virtual on-screen keyboard |
| `keyshortcuts` | `keyshortcuts/keyshortcuts.js` | `Prado.KeyShortcuts` key-binding registry for `TWebControl.KeyShortcuts` and `register()`; see [TKeyShortcuts](../UI/WebControls/TKeyShortcuts.md) |
| `slider` | `controls/slider.js` | Range slider |
| `canvas` | `controls/canvas.js` | TCanvas `ClientSide.OnDraw`: draws on load, after a callback, and on resize; matches the device pixel ratio |
| `accordion` | `controls/accordion.js` | Expand/collapse panels |
| `tabpanel` | `controls/tabpanel.js` | Tabbed interface |
| `proofofwork` | `controls/proofofwork-solver.js`, `controls/proofofwork.js` | TProofOfWork client; the solver file is also its Web Worker script |
| `unsavedchanges` | `controls/unsavedchanges.js` | TUnsavedChangesGuard: changed-field marks and the `beforeunload` warning |
| `serviceworker` | `serviceworker/serviceworker.js` | `Prado.ServiceWorker`: registration, update prompt, page/worker messages for [TServiceWorker](../UI/WebControls/TServiceWorker.md); the `worker*.js` files beside it run in the worker and are served by [TServiceWorkerService](../Services/ServiceWorker/TServiceWorkerService.md) (4.4.0) |
| `sharedconnection` | `sharedconnection/sharedconnection.js` | `Prado.SharedConnection`: one live connection per key for all tabs of the origin, through a Web Lock leader and a `BroadcastChannel` relay, with handover by last message ID; `send()` from any tab through the leader; any `open(resumeId, emit)` transport, `eventSource()` built in (4.4.0) |

External packages (jQuery, jQuery UI, TinyMCE, HighlightJS, Clipboard) are sourced from `bower_components` and declared in `packages.php`.

## Patterns & Gotchas

- **Callback document events** — `Prado.CallbackRequest` dispatches `prado:callbackRedirect` (`detail.url`) on `document` before a server redirect, and `prado:callbackUpdated` (`detail.request`) after the response actions run. [TUnsavedChangesGuard](../UI/WebControls/TUnsavedChangesGuard.md) uses both (@since 4.4.0).
- **Never reference JS files directly** — always use the package name via [TClientScriptManager::registerPackage()](../UI/TClientScriptManager.md). The manager resolves dependencies, deduplicates, and handles publishing.
- **TJavaScriptLiteral** must be used for any PHP value that is already valid JavaScript (function references, pre-encoded JSON). `quoteJsLiteral()` wraps a value in one; `encode()` otherwise quotes every string.
- **Package manifests** — every file a package lists must exist under its folder, and every dependency must name a package; `TJavaScriptPackagesTest` checks both manifests.
- **Minified packages** — outside Debug mode `TClientScriptManager` serves `name.min.js` and `name.min.css`, written once beside the published package file by `TJavaScript::getMinifier()` and `TStyleSheetHelper::getMinifier()`. An existing `.min` file is kept, so a changed minifier applies to packages published after it.
