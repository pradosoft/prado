# Web/Javascripts/SUMMARY.md

Client-side JavaScript/CSS package registry and asset utilities consumed by `TClientScriptManager`.

## Classes

- **`TJavaScript`** — Static utility class; renders script tags/blocks (`renderScriptFile()`, `renderScriptBlock()`), quotes and encodes PHP values for JavaScript (`quoteString()`, `quoteJsLiteral()`, `encode()`, `jsonEncode()`), and minifies (`JSMin()`).

- **`TJavaScriptAsset`** — Represents a script asset URL; properties: `Url`, `Async`.

- **`TJavaScriptLiteral`** — Wraps a raw JavaScript expression that should NOT be quoted when embedded in JavaScript context.

- **`TJavaScriptString`** — Wraps a string value that SHOULD be quoted as a JS string literal.
