# Util/Helpers/TEscCharsetConverter

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TEscCharsetConverter`**

## Class Info
**Location:** `framework/Util/Helpers/TEscCharsetConverter.php`
**Namespace:** `Prado\Util\Helpers`

## Overview
ESC charset encoding converter (`@since 4.3.0`). Translates between the ISO/IEC 2022 escape sequences that designate a character set and the iconv names of those character sets.

A character set has one sequence for each of G0, G1, G2, and G3. The intermediate byte selects the G set, and the final byte selects the character set in the ISO-IR register.

| Character set | G0 | G1 | G2 | G3 |
|---|---|---|---|---|
| 94 characters (ASCII, ISO 646 variants) | `ESC (` | `ESC )` | `ESC *` | `ESC +` |
| 96 characters (ISO 8859 parts) | `ESC ,` | `ESC -` | `ESC .` | `ESC /` |
| 94 by 94 characters (JIS) | `ESC $ (` | `ESC $ )` | `ESC $ *` | `ESC $ +` |

## Key Methods

| Method | Description |
|--------|-------------|
| `static decodeEscapeCharset(string $charset): ?string` | Convert ESC sequence to iconv encoding name. Reads every G form. The input is trimmed of ESC bytes and split on ESC, and the first known sequence wins; `null` when none is known. |
| `static encodeEscapeCharset(string $charset): ?string` | Convert iconv encoding name to ESC sequence: the G1 form (`ESC -`) of a 96-character set, the first map key (the G0 form) of any other; `null` when the name is not known. |

## Constants

| Constant | Description |
|----------|-------------|
| `ESC_CHAR_ENCODINGS_MAP` | Map of ESC sequences to iconv encoding names. Each encoding has four sequences (for G0, G1, G2 and G3); several names (for example `ISO-5427`, `CSN 369103`) are not yet in iconv. Where two final bytes designate one character set, the first is the one `encodeEscapeCharset()` writes. |
| `G1_96_CHARSET` | The intermediate byte `-` that designates a 96-character set as G1 (`@since 4.3.3`). |

## ISO 8859 Final Bytes

| Part | Final byte | ISO-IR | | Part | Final byte | ISO-IR |
|---|---|---|---|---|---|---|
| 8859-1 | `A` | 100 | | 8859-9 | `M` | 148 |
| 8859-2 | `B` | 101 | | 8859-10 | `V` | 157 |
| 8859-3 | `C` | 109 | | 8859-11 | `T` | 166 |
| 8859-4 | `D` | 110 | | 8859-13 | `Y` | 179 |
| 8859-5 | `L` | 144 | | 8859-14 | `_` | 199 |
| 8859-6 | `G` | 127 | | 8859-15 | `b` | 203 |
| 8859-7 | `F` | 126 | | 8859-16 | `f` | 226 |
| 8859-8 | `H` | 138 | | | | |

## Gotchas

- `ESC - E` is ISO-IR 111 (ECMA Cyrillic, ECMA-113 first edition). It decodes to `ISO-8859-5`, which PRADO 4.3.2 and earlier designate with `E`. `encodeEscapeCharset('ISO-8859-5')` writes `ESC - L`. A file that holds ECMA Cyrillic under `E` is misread.
- ISO/IEC 2022 has no G0 designation of a 96-character set. `ESC ,` is read, and never written.
- IPTC IIM record 1:90 uses these sequences: `ESC % G` for UTF-8, `ESC - A` for ISO 8859-1.

## See Also

- [ISO/IEC 2022](https://en.wikipedia.org/wiki/ISO/IEC_2022)
- [ISO-IR](https://en.wikipedia.org/wiki/ISO-IR)
- [iconv](https://www.php.net/iconv)
