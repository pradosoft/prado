# Web/Javascripts/TJavaScript

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Javascripts](./INDEX.md) / **`TJavaScript`**

## Class Info
**Location:** `framework/Web/Javascripts/TJavaScript.php`
**Namespace:** `Prado\Web\Javascripts`
**Since:** 3.0

## Overview
`TJavaScript` is a static utility class that renders, encodes, and minimizes JavaScript for Prado's client-side infrastructure. It handles script-file `<script src>` tags, inline `<script>` blocks, JSON encoding/decoding, JavaScript string quoting, JavaScript literal markers, and JSMin-based minification. All methods are static; the class is never instantiated.

## Methods

| Method | Returns | Description |
|--------|---------|-------------|
| `static renderScriptFiles(array $files): string` | `string` | Renders a list of `<script src="…">` tags for the given URLs. |
| `static renderScriptFile(TJavaScriptAsset\|string $asset): string` | `string` | Renders a single `<script src="…">` tag for a URL or `TJavaScriptAsset`. |
| `static renderScriptBlocks(array $scripts): string` | `string` | Wraps an array of JavaScript blocks in a single `<script>` tag. |
| `static renderScriptBlocksCallback(array $scripts): string` | `string` | Renders JavaScript blocks for an Ajax callback response. |
| `static renderScriptBlock(string $script): string` | `string` | Wraps a single JavaScript block in a `<script>` tag. |
| `static quoteString(string $js): string` | `string` | Escapes and wraps `$js` in double quotes so it is safe as a JavaScript string literal. |
| `static quoteJsLiteral(mixed $js): TJavaScriptLiteral` | `TJavaScriptLiteral` | Marks `$js` as a raw JavaScript expression, preventing further encoding by `encode()`. |
| `static isJsLiteral(mixed $js): bool` | `bool` | Returns `true` when `$js` has been marked as a JavaScript literal. |
| `static encode(mixed $value, bool $toMap = true, bool $encodeEmptyStrings = false): string` | `string` | Encodes a PHP variable into its JavaScript representation. Floats `NaN`, `INF`, and `-INF` render as `Number.NaN`, `Number.POSITIVE_INFINITY`, and `Number.NEGATIVE_INFINITY`. Associative-array and object keys are written through `quoteKey()`. A plain object's properties are encoded with the same `$toMap` and `$encodeEmptyStrings` flags as the call. @since 3.1.5 |
| `static jsonEncode(mixed $value, mixed $options = 0): string` | `string` | Encodes `$value` via `json_encode()` and returns the JSON string. When a globalization charset other than UTF-8 is set, the value is converted to UTF-8 first; an unrecognized or empty encoding is skipped rather than raising, and a string `iconv` cannot transcode is left unchanged. |
| `protected static quoteKey(int\|string $key): string` | `string` | Quotes an object key for `encode()` in single quotes; control characters, `'`, `\`, `<`, `>`, and `&` become `\xNN` escapes and U+2028/U+2029 become `\uNNNN`, so a key cannot end the string or the enclosing `<script>`. @since 4.3.3 |
| `static jsonDecode(string $value, bool $assoc = false, int $depth = 512): mixed` | `mixed` | Decodes a JSON string via `json_decode()` and returns the PHP variable. |
| `static JSMin(string $code): string` | `string` | Minimizes JavaScript source using a Douglas Crockford JSMin implementation. |

## Change Log
- 4.3.3 — `encode()` renders `NaN` as `Number.NaN` and escapes object keys; `jsonEncode()` skips an empty or unrecognized charset, converts `stdClass` properties, and leaves a string `iconv` cannot transcode unchanged.

## See Also

- [`TJavaScriptAsset`](TJavaScriptAsset.md) — represents a versioned script asset file
- [`TJavaScriptLiteral`](TJavaScriptLiteral.md) — marker class for raw JS expressions
- [`TClientScriptManager`](../UI/TClientScriptManager.md) — orchestrates script registration and uses this class for rendering
