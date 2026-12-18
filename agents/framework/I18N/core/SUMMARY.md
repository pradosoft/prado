# I18N/core/SUMMARY.md

Core I18N engine providing culture information, message source backends, message formatting, plural/choice rules, number formatting, and caching.

## Classes

- **`CultureInfo`** — Represents a specific locale (e.g., `en_AU`); ICU locale data via `findInfo()`, number/unit formatting via `TNumberFormatterTrait`; methods: `getCultureInfo()`, `getNativeName()`, `getUnit($unitType)`, `formatUnit()`.

- **`CultureInfoUnits`** — Data class holding ICU unit bundle data for `CultureInfo::getUnit()` / `formatUnit()` / `formatPerUnit()`.

- **`TIntlDateFormatterTrait`** — Trait caching `\IntlDateFormatter` instances (@since 4.3.3).

- **`TNumberFormatterTrait`** — Shared trait providing the cached `\NumberFormatter` factory `getFormatter()`.

- **`IMessageSource`** — Interface for translation backends; methods: `load()`, `read()`, `save()`, `append()`, `delete()`, `update()`, `catalogues()`, `setCulture()`, `getCulture()`.

- **`MessageSource`** — Abstract base with factory method `MessageSource::factory($type, $source)`; valid types: `'XLIFF'`, `'PHP'`, `'gettext'`, `'Database'`.

- **`MessageSource_XLIFF`** — XLIFF (`.xlf`) XML-format message storage.

- **`MessageSource_PHP`** — PHP array-based message storage; each catalogue is a `.php` file returning `['source' => 'translation']`.

- **`MessageSource_gettext`** — GNU Gettext `.po`/`.mo` message storage.

- **`MessageSource_Database`** — Database-backed message storage using `TDbConnection`.

- **`TMessageSourceIOException`** — Exception thrown on catalogue read/write failures.

- **`MessageFormat`** — Looks up translated strings from an `IMessageSource` and applies literal `strtr()` token substitution.

- **`ChoiceFormat`** — Prado choice notation (bracket sets and `{n: expression}`) selecting a string for a number; parsed without `eval()`.

- **`MessageCache`** — Filesystem cache for compiled message catalogues; invalidates when source file `mtime` changes.

- **`TCache_Lite`** — Lightweight file-based cache used internally by `MessageCache`.
