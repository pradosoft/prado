# I18N/core/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / **`core`**

| Directory | Purpose |
|---|---|
| [Gettext/](Gettext/INDEX.md) | GNU Gettext `.po`/`.mo` file reader/writer |

## Purpose

Core I18N engine: culture information, message source backends, message formatting, plural/choice rules, number formatting, and a lightweight cache. Used internally by `framework/I18N/` ([`TGlobalization`](../TGlobalization.md), [`TTranslate`](../TTranslate.md), etc.).

## Classes

### Culture & Locale

- **[`CultureInfo`](CultureInfo.md)** — Represents a specific locale (e.g., `en_AU`, `zh_CN`). Uses [`TNumberFormatterTrait`](TNumberFormatterTrait.md) for number/currency/unit formatting. Key methods: `getCultureInfo()` (cached factory), `findInfo($path)`, `getNativeName()`, `getCurrencies()`, `getUnit($unitType)`, `formatUnit($number, $unitType)`. Locale names follow ISO 639 + ISO 3166 (`language_REGION`).

- **[`CultureInfoUnits`](CultureInfoUnits.md)** — Data class holding ICU unit bundle data used by [`CultureInfo::getUnit()`](CultureInfo.md) / `formatUnit()` / `formatPerUnit()`.

- **[`TNumberFormatterTrait`](TNumberFormatterTrait.md)** — Shared trait providing the cached `\NumberFormatter` factory `getFormatter($culture, $format)`. Used by [`CultureInfo`](CultureInfo.md) (`formatNumber()`, `formatUnit()`, ...) and [`TNumberFormat`](../TNumberFormat.md) (parent directory).

- **[`TIntlDateFormatterTrait`](TIntlDateFormatterTrait.md)** — Trait providing a static cache for `\IntlDateFormatter` instances keyed by `[culture][datetype][timetype]`. Returns `null` when the `intl` extension is absent. Used by [`TDateFormat`](../TDateFormat.md). @since 4.3.3

### Message Sources

- **[`IMessageSource`](IMessageSource.md)** — Interface for translation backends. Methods: `load($catalogue)`, `read()`, `save()`, `append()`, `delete()`, `update()`, `catalogues()`, `setCulture()`, `getCulture()`.

- **[`MessageSource`](MessageSource.md)** — Abstract base with factory method: `MessageSource::factory($type, $source)`. Valid `$type` values: `'XLIFF'`, `'PHP'`, `'gettext'`, `'Database'` (or a custom class file). Handles catalogue loading, caching (`setCache(MessageCache)`), and culture fallback.

- **[`MessageSource_XLIFF`](MessageSource_XLIFF.md)** — XLIFF (`.xlf`) XML-format message storage. Industry-standard translation file format.

- **[`MessageSource_PHP`](MessageSource_PHP.md)** — PHP array-based message storage. Each catalogue is a `.php` file returning `['source' => 'translation']`.

- **[`MessageSource_gettext`](MessageSource_gettext.md)** — GNU Gettext `.po`/`.mo` message storage. Uses [`TGettext_MO`](Gettext/TGettext_MO.md)/[`TGettext_PO`](Gettext/TGettext_PO.md) from `Gettext/` subdirectory.

- **[`MessageSource_Database`](MessageSource_Database.md)** — Database-backed message storage. Uses a [`TDbConnection`](../../Data/TDbConnection.md) (named by connection ID) to store/retrieve translations in the `catalogue` and `trans_unit` tables (schemas in `I18N/schema/`).

- **[`TMessageSourceIOException`](TMessageSourceIOException.md)** — Exception thrown on catalogue read/write failures.

### Message Formatting

- **[`MessageFormat`](MessageFormat.md)** — Looks up translated strings from an [`IMessageSource`](IMessageSource.md) and applies literal `strtr()` token substitution (not ICU `MessageFormatter`). Usage:
  ```php
  $source = MessageSource::factory('XLIFF', '/path/to/messages/');
  $source->setCulture('fr_FR');
  $fmt = new MessageFormat($source);
  echo $fmt->format('Hello {name}', ['{name}' => 'Alice']);
  ```

- **[`ChoiceFormat`](ChoiceFormat.md)** — Prado's choice notation for plural/interval rules: `[0] none |[1] one item |(1,Inf] {n} items`, with bracket sets and `{n: expression}` sets that `ChoiceFormat` parses itself (no `eval()`). Used by [`TChoiceFormat`](../TChoiceFormat.md); it is not an ICU pattern.

### Caching

- **[`MessageCache`](MessageCache.md)** — Filesystem cache for compiled message catalogues. Stores serialized translation arrays in a cache directory (default lifetime 3153600 s; `setLifeTime()` propagates to `TCache_Lite`). Invalidates when the source file `mtime` changes.

- **[`TCache_Lite`](TCache_Lite.md)** — Lightweight file-based cache (legacy). Used internally by [`MessageCache`](MessageCache.md) as a low-dependency alternative to the full Prado cache stack.

## Subdirectory: `Gettext/`

[`TGettext`](Gettext/TGettext.md), [`TGettext_MO`](Gettext/TGettext_MO.md), [`TGettext_PO`](Gettext/TGettext_PO.md) — GNU Gettext `.po`/`.mo` file reader/writer.

## Patterns & Gotchas

- **Always use [`MessageSource::factory()`](MessageSource.md)** to create a message source — never instantiate backends directly.
- **Culture fallback** — a catalogue is read for `zh_CN`, then `zh`, then the bare catalogue; the first variant that has the message wins (`MessageFormat` scans the loaded variants in order).
- **`MessageCache` invalidation** — cache is based on source file `mtime`; changes to translation files are picked up automatically on the next request.
- **`ChoiceFormat` syntax** — choices are separated by `|`; each is preceded by a bracket set (`[1,2]`, `(1,2)`, `{1,2,3}`, `[-Inf,0)`) or `{n: expression}`; `format()` returns `false` when no set matches.
- **`TCache_Lite`** writes to a temp directory; ensure that directory is writable and not shared across application instances with different locale data.
