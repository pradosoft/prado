# I18N/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../INDEX.md) / **`I18N`**

| Directory | Purpose |
|---|---|
| [core/](core/INDEX.md) | Core I18N engine: culture information, message source backends, message formatting, plural/choice rules, number formatting, and a lightweight cache. |
| [core/Gettext/](core/Gettext/INDEX.md) | GNU Gettext `.po`/`.mo` file reader/writer |

## Purpose

Internationalization and localization for the Prado framework. Covers culture-aware date/number formatting, message translation, plural-choice formatting, and browser-language auto-detection.

## Classes

### Module & Configuration

- **[`TGlobalization`](TGlobalization.md)** — [`TModule`](../TModule.md) subclass. Register in `application.xml`. Properties: `Culture`, `Charset`, `DefaultCulture`, `DefaultCharset`, `TranslateDefaultCulture`, `TranslationCatalogue`, `IsCultureRTL`; configures the message source through a `<translation>` element (PHP key `translate`). Access via `TApplication::getGlobalization()`.

- **[`TGlobalizationAutoDetect`](TGlobalizationAutoDetect.md)** — Extends [`TGlobalization`](TGlobalization.md); auto-sets `Culture` from the HTTP `Accept-Language` header.

### Formatting

- **[`TDateFormat`](TDateFormat.md)** — Template control (`<com:TDateFormat>`) that renders a localized date/time through `IntlDateFormatter`. Properties: `Value`, `Pattern` (ICU pattern or preset such as `"medium long"`), `DefaultText`, `Culture`, `Charset`.

- **[`TNumberFormat`](TNumberFormat.md)** — Template control that renders a localized number through `NumberFormatter`: `Type` (decimal, currency, percentage, ...), `Currency`, `Pattern`, `Value`.

- **[`TChoiceFormat`](TChoiceFormat.md)** — Template control for plural/choice selection: maps `Value` to one of several strings using [`ChoiceFormat`](core/ChoiceFormat.md) notation (e.g., `[0] no items |[1] one item |(1,Inf] {Value} items`; `{n: n % 10 > 1 && n % 10 < 5}` expressions express language-specific plural rules).

- **`TSimpleDateFormatter`** (in [`Util/`](../Util/INDEX.md)) — Non-locale-aware date formatting for simple cases.

### Template Controls

- **[`TTranslate`](TTranslate.md)** — Template control (`<com:TTranslate>`). Renders translated text. Supports named parameter substitution via `<com:TTranslateParameter>`.

- **[`TTranslateParameter`](TTranslateParameter.md)** — Named parameter `<Key>=<Value>` for use inside `<com:TTranslate>`.

- **[`TI18NControl`](TI18NControl.md)** — Base for I18N-aware PRADO controls. Thin wrapper around `TI18NControlTrait`.

- **[`TI18NControlTrait`](TI18NControlTrait.md)** — Trait providing `Culture` and `Charset` properties with hierarchical fallback to application globalization settings. Extracted so non-`TI18NControl` subclasses can reuse the same logic. @since 4.3.3

- **[`Translation`](Translation.md)** — Static helper holding one [`MessageFormat`](core/MessageFormat.md) per catalogue (`init()`, `formatter()`, `saveMessages()`).

## Subdirectories

### `core/` — Message Sources & Translation Engine

- **[`IMessageSource`](core/IMessageSource.md)** — Interface: `load()`, `read()`, `save()`, `append()`, `delete()`, `update()`, `catalogues()`.
- **[`MessageSource`](core/MessageSource.md)** — Abstract base with factory method `MessageSource::factory($type, $source)`. Valid types: `'XLIFF'`, `'PHP'`, `'gettext'`, `'Database'`. Always use the factory — never instantiate backends directly.
- **[`MessageSource_XLIFF`](core/MessageSource_XLIFF.md)** — XLIFF (XML Localization Interchange File Format) backend.
- **[`MessageSource_gettext`](core/MessageSource_gettext.md)** — GNU gettext (`.po` / `.mo` files) backend.
- **[`MessageSource_PHP`](core/MessageSource_PHP.md)** — PHP array-based translation files.
- **[`MessageSource_Database`](core/MessageSource_Database.md)** — Database-backed translations.
- **[`MessageFormat`](core/MessageFormat.md)** — Looks up translated strings in a message source and substitutes tokens literally (`strtr()` with the keys of the argument array, e.g. `'{name}'`).
- **[`ChoiceFormat`](core/ChoiceFormat.md)** — Prado's choice notation for plural/interval selection (e.g., `[0] none |[1] one item |(1,Inf] {n} items`), parsed without `eval()`. Used by [`TChoiceFormat`](TChoiceFormat.md).
- **[`MessageCache`](core/MessageCache.md)** — Filesystem cache for compiled catalogues. Invalidates when the source file `mtime` changes.
- **[`TCache_Lite`](core/TCache_Lite.md)** — Lightweight file-based cache used internally by [`MessageCache`](core/MessageCache.md); low-dependency alternative to the full Prado cache stack.
- **[`CultureInfo`](core/CultureInfo.md)** — ICU-based culture data for 100+ locales: language names, country codes, date/time patterns, number formats, calendar types. Uses [`TNumberFormatterTrait`](core/TNumberFormatterTrait.md) (cached `NumberFormatter`) for `formatNumber()`, `formatUnit()`, `formatPerUnit()`.
- **[`CultureInfoUnits`](core/CultureInfoUnits.md)** — ICU unit bundle data for [`CultureInfo::getUnit()`](core/CultureInfo.md) / `formatUnit()` / `formatPerUnit()`.
- **[`TNumberFormatterTrait`](core/TNumberFormatterTrait.md)** — Shared trait for number/currency/percentage formatting via ICU pattern strings.
- **[`TMessageSourceIOException`](core/TMessageSourceIOException.md)** — Exception thrown on catalogue read/write failures.

#### `core/Gettext/` — GNU Gettext File I/O

- **[`TGettext`](core/Gettext/TGettext.md)** — Abstract base for `.po`/`.mo` file handling.
- **[`TGettext_MO`](core/Gettext/TGettext_MO.md)** — Reads/writes compiled binary `.mo` files; handles both endiannesses. Used at runtime.
- **[`TGettext_PO`](core/Gettext/TGettext_PO.md)** — Reads/writes source text `.po` files including plural forms and metadata headers. Used for translation authoring.

### `schema/` — Database Schema

SQL schema files for creating translation tables in different DBMS (used with [`MessageSource_Database`](core/MessageSource_Database.md)).

## Conventions

- **Culture format:** RFC 4646 tags — `en_US`, `zh_CN`, `pt_BR`.
- **Message catalogues:** Organize by domain (e.g., `'messages'`, `'app.users'`). Configured on the message source in `application.xml`.
- **Parameter substitution:** the keys of the argument array (e.g. `'{name}'`, `'{0}'`) are replaced literally in message strings.
- **Exception messages are different:** the message files in `framework/Exceptions/messages/` are ICU `MessageFormat` patterns formatted by `TException` (not by this package).
- **Culture fallback:** a source reads `zh_CN`, then `zh`, then the bare catalogue; untranslated strings are returned as written (optionally wrapped with the `marker`).
- **`TranslateDefaultCulture = false`** — Skip translation when the current culture equals the default (avoids a lookup round-trip).

## Gotchas

- [`TGlobalization`](TGlobalization.md) must be initialized before any translation is attempted (module init order matters).
- Culture string must exactly match an ICU locale tag; invalid tags silently fall back to the default.
- [`TChoiceFormat`](TChoiceFormat.md) plural expressions vary significantly by language — test with multiple values; a number that matches no set renders nothing.
