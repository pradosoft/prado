# Util/TUtf8Converter

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TUtf8Converter`**

## Class Info
**Location:** `framework/Util/TUtf8Converter.php`
**Namespace:** `Prado\Util`
**Since:** 4.0.2

## Overview
`TUtf8Converter` is a static wrapper around `iconv()` that converts strings to and from UTF-8, optionally under a language-specific `LC_CTYPE` locale. A failed conversion never throws: `iconv()` warnings are silenced and the original string is returned, so the result is not guaranteed to be UTF-8 (or the target encoding).

## Methods

| Method | Description |
|--------|-------------|
| `static toUTF8($string, $from, $lang = null)` | Converts `$string` from `$from` to UTF-8. A `$from` of `'UTF-8'` returns `$string` unchanged; otherwise the string is cast to string and converted. |
| `static fromUTF8($string, $to, $lang = null)` | Converts a UTF-8 `$string` to `$to`, with the same rules. |
| `static parseEncodingLanguage(string &$encoding, &$lang)` | Splits `'ASCII.de'` into `$encoding = 'ASCII'` and `$lang = 'de'` (at the first `.`); leaves both alone when there is no `.`. |

`$lang` is a locale name for `setlocale(LC_CTYPE, ...)`, which iconv's transliteration depends on. When `$lang` is null, both methods call `parseEncodingLanguage()` on the encoding, so `toUTF8($s, 'ASCII.de')` converts from `ASCII` under locale `de`. An explicit `$lang` skips the parsing, so a `.` in the encoding then stays in the iconv name.

## Locale Handling

The private `convert()` (@since 4.3.3) sets `LC_CTYPE` to `$lang` when it is not null, runs `@iconv()`, and restores the previous locale in a `finally`. The locale is per process, not per thread, so avoid `$lang` in threaded runtimes.

## Change Log

- 4.3.3 — A failed `iconv()` returns the string; its warning threw `TPhpErrorException` before the fallback ran, and the changed `LC_CTYPE` locale was not restored (#1590).
- 4.3.3 — `parseEncodingLanguage()` splits `'ASCII.de'`; the `explode()` arguments were reversed.
