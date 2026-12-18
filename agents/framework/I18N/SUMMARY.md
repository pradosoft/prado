# I18N/SUMMARY.md

Internationalization and localization covering culture-aware date/number formatting, message translation, plural-choice formatting, and browser-language auto-detection.

## Classes

- **`TGlobalization`** — `TModule` subclass managing culture, charset, and translation; properties: `Culture`, `Charset`, `DefaultCulture`, `DefaultCharset`, `TranslateDefaultCulture`, `TranslationCatalogue`.

- **`TGlobalizationAutoDetect`** — Extends `TGlobalization`; auto-sets `Culture` from HTTP `Accept-Language` header.

- **`TDateFormat`** — Template control rendering a localized date/time (`Value`, `Pattern`, `Culture`).

- **`TNumberFormat`** — Template control rendering a localized number (`Type`, `Currency`, `Pattern`).

- **`TChoiceFormat`** — Template control selecting a plural/choice string for a numeric `Value` (`ChoiceFormat` notation).

- **`TTranslate`** — Template control (`<com:TTranslate>`) rendering translated text with named parameter substitution.

- **`TTranslateParameter`** — Named parameter `<Key>=<Value>` for use inside `<com:TTranslate>`.

- **`TI18NControl`** / **`TI18NControlTrait`** — Base class and trait giving a control `Culture` and `Charset` with globalization fallback.

- **`Translation`** — Static helper holding one `MessageFormat` per catalogue; subdirectory `core/` (message sources, `MessageFormat`, `ChoiceFormat`, `CultureInfo`, caches, `Gettext/`) and `schema/` (SQL for `MessageSource_Database`).
