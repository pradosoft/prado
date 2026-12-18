# Util/Helpers/TEscCharsetConverter

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TEscCharsetConverter`**

## Class Info
**Location:** `framework/Util/Helpers/TEscCharsetConverter.php`
**Namespace:** `Prado\Util\Helpers`

## Overview
ESC charset encoding converter (`@since 4.3.0`). Translates between ISO/IEC escape character sequences and iconv character encodings.

## Key Methods

| Method | Description |
|--------|-------------|
| `static decodeEscapeCharset(string $charset): ?string` | Convert ESC sequence to iconv encoding name. The input is trimmed of ESC bytes and split on ESC, and the first known sequence wins; `null` when none is known. |
| `static encodeEscapeCharset(string $charset): ?string` | Convert iconv encoding name to ESC sequence. Returns the first matching map key (the G0 sequence) or `null`. |

## Constants

| Constant | Description |
|----------|-------------|
| `ESC_CHAR_ENCODINGS_MAP` | Map of ESC sequences to iconv encoding names. Each encoding has four sequences (for G0, G1, G2 and G3); several names (for example `ISO-5427`, `CSN 369103`) are not yet in iconv. |

## See Also

- [ISO/IEC 2022](https://en.wikipedia.org/wiki/ISO/IEC_2022)
- [iconv](https://www.php.net/iconv)
