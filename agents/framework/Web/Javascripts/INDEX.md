# Web/Javascripts/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`Javascripts`**

## Purpose

Client-side JavaScript/CSS package registry and asset utilities for the Prado web layer. Defines the package dependency graph consumed by [TClientScriptManager](../UI/TClientScriptManager.md) and provides PHP-side helpers for rendering script/style tags.

## PHP Classes

- **[TJavaScript](TJavaScript.md)** — Static utility class. Methods:
  - `renderScriptFile($asset)` / `renderScriptFiles($files)` — render `<script src="...">` tags for a URL or [TJavaScriptAsset](TJavaScriptAsset.md).
  - `renderScriptBlock($script)` / `renderScriptBlocks($scripts)` / `renderScriptBlocksCallback($scripts)` — render inline `<script>` blocks, or callback-response script.
  - `quoteString($js)` — quotes a string as a JavaScript string literal.
  - `quoteJsLiteral($js)` / `isJsLiteral($js)` — mark/test a raw JavaScript expression ([TJavaScriptLiteral](TJavaScriptLiteral.md)) that `encode()` leaves unencoded.
  - `encode($value, $toMap, $encodeEmptyStrings)` — encodes a PHP value as a JavaScript expression (`NaN`/`±INF` as `Number.*`, object keys escaped).
  - `jsonEncode($value)` / `jsonDecode($value)` — `json_encode` (throwing, with a charset-to-UTF-8 conversion) and `json_decode` wrappers.
  - `JSMin($code)` — minifies JavaScript.

- **[TJavaScriptAsset](TJavaScriptAsset.md)** — Represents a script asset URL with an `Async` flag; `__toString()` renders the `<script>` tag. Properties: `Url`, `Async`.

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

| Package | File(s) | Purpose |
|---|---|---|
| `prado` | `prado.js`, `controls/controls.js` | Framework core, jQuery OOP layer, behaviors, events |
| `logger` | `logger/logger.js` | Client-side log console |
| `ajax` | `activecontrols/ajax3.js`, `activecontrols/activecontrols3.js` | Callback/postback AJAX system |
| `validator` | `validator/validation3.js` | Client-side form validation |
| `datepicker` | `datepicker/datepicker.js` | Calendar date picker widget |
| `colorpicker` | `colorpicker/colorpicker.js` | HSB color picker widget |
| `ratings` | `ratings/ratings.js` | Star/block ratings widget |
| `htmlarea` | `controls/htmlarea.js` | TinyMCE v3/v4 rich text editor integration |
| `htmlarea5` | `controls/htmlarea5.js` | TinyMCE v5+ integration |
| `inlineeditor` | `activecontrols/inlineeditor.js` | Inline content editing |
| `activedatepicker` | `activecontrols/activedatepicker.js` | AJAX-enhanced date picker |
| `activefileupload` | `activefileupload/activefileupload.js` | AJAX file upload with progress |
| `keyboard` | `controls/keyboard.js` | Virtual on-screen keyboard |
| `slider` | `controls/slider.js` | Range slider |
| `accordion` | `controls/accordion.js` | Expand/collapse panels |
| `tabpanel` | `controls/tabpanel.js` | Tabbed interface |

External packages (jQuery, jQuery UI, TinyMCE, HighlightJS, Clipboard) are sourced from `bower_components` and declared in `packages.php`.

## Patterns & Gotchas

- **Never reference JS files directly** — always use the package name via [TClientScriptManager::registerPackage()](../UI/TClientScriptManager.md). The manager resolves dependencies, deduplicates, and handles publishing.
- **TJavaScriptLiteral** must be used for any PHP value that is already valid JavaScript (function references, pre-encoded JSON). Pass it through `quoteJsLiteral()` so `encode()` emits it unquoted; a plain PHP string is encoded as a quoted JavaScript string.
- **Asset versioning** — cache-busting for published scripts comes from [TAssetManager](../TAssetManager.md) (`AppendTimestamp`, and a published directory hash that mixes the framework version); `TJavaScriptAsset` carries only a URL and an `Async` flag.
