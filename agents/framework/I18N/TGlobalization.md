# I18N/TGlobalization

### Directories
[framework](../INDEX.md) / [I18N](./INDEX.md) / **`TGlobalization`**

## Class Info
**Location:** `framework/I18N/TGlobalization.php`
**Namespace:** `Prado\I18N`
**Extends:** [TModule](../TModule.md)

## Overview
TGlobalization is the application's internationalization module. It holds the current and default culture and charset, the message translation configuration (which message source [Translation](./Translation.md) builds), and helpers for culture variants, localized resource files, and right-to-left detection. It registers itself with `TApplication::setGlobalization()` in `init()`. Subclass it to change how culture and charset are determined; [TGlobalizationAutoDetect](./TGlobalizationAutoDetect.md) does so from the browser. The formatting controls ([TDateFormat](./TDateFormat.md), [TNumberFormat](./TNumberFormat.md), [TTranslate](./TTranslate.md), [TChoiceFormat](./TChoiceFormat.md)) read their defaults from it.

## Configuration

```xml
<modules>
    <module id="globalization" class="Prado\I18N\TGlobalization"
            DefaultCulture="en_US" DefaultCharset="UTF-8">
        <translation type="gettext" source="Application.messages" catalogue="messages"
                     autosave="true" cache="true" marker="@@" />
    </module>
</modules>
```

**PHP equivalent** (the translation settings sit under the `translate` key, not `translation`):
```php
return [
    'modules' => [
        'globalization' => [
            'class' => 'Prado\I18N\TGlobalization',
            'properties' => ['DefaultCulture' => 'en_US', 'DefaultCharset' => 'UTF-8'],
            'translate' => [
                'type' => 'gettext',
                'source' => 'Application.messages',
                'autosave' => 'true',
                'cache' => 'true',
            ],
        ],
    ],
];
```

## Properties

| Property | Description |
|----------|-------------|
| `Culture` | Current culture in POSIX form (`en_US`). Defaults to `DefaultCulture` at `init()`. BCP 47 hyphens (`en-US`) are normalized to underscores on set; a change resets the cached `IsCultureRTL` |
| `Charset` | Current charset; defaults to `DefaultCharset` at `init()` |
| `DefaultCulture` | Fallback culture (default `'en'`); hyphens normalized on set |
| `DefaultCharset` | Fallback charset (default `'UTF-8'`) |
| `TranslateDefaultCulture` | bool, default `true`. When `false`, `getTranslationConfiguration()` returns `null` while `Culture` equals `DefaultCulture`, so no translation lookup happens |
| `TranslationConfiguration` | Read-only (`setTranslationConfiguration()` is protected): the translation settings array/map described below, or `null` as above |
| `TranslationCatalogue` | Catalogue of the translation configuration (`messages` is the usual default); `null` when none is configured. The setter updates the configuration |
| `IsCultureRTL` | `getIsCultureRTL($culture = null)`: whether the culture (default: current) is right-to-left, from `CultureInfo` `layout/characters`, cached for the current culture. `setIsCultureRTL($rtl)` overrides the cache (@since 4.2.0) |

## Translation Configuration

| Key | Meaning |
|-----|---------|
| `type` | Message source type: `XLIFF`, `gettext`, `PHP`, or `Database` ([MessageSource](./core/MessageSource.md) factory) |
| `source` | For `XLIFF`/`gettext`/`PHP`: a namespace path to the message directory, created when missing (permissions from `Prado::getDefaultDirPermissions()`). For `Database`: the connection ID |
| `catalogue` | Default catalogue |
| `autosave` | Save untranslated messages at `OnEndRequest` (`Translation::saveMessages()`) |
| `cache` | When true, replaced with `<runtime path>/i18n`, created when missing; otherwise removed |
| `marker` | Text placed before and after untranslated messages |
| `filename` | Passed to the factory (database table name, etc.) |

`setTranslationConfiguration()` throws [TConfigurationException](../Exceptions/TConfigurationException.md): `globalization_source_required` (a file type without `source`), `globalization_source_invalid` (`source` is not a namespace path), `globalization_source_path_failed` (source directory cannot be created), `globalization_cache_path_failed` (cache directory cannot be created).

## Methods
- `getCultureVariants($culture = null): array` — culture and its less specific forms, most specific first (`en_US` gives `['en_US', 'en']`).
- `getLocalizedResource($file, $culture = null): array` — candidate file paths, in priority order: `dir/<variant>/name.ext` for each variant, then `dir/name.<variant>.ext` for each variant, then the file itself. The caller checks existence.

```php
$g = Prado::getApplication()->getGlobalization();   // or $app->getGlobalization(false) to get null when absent
$culture = $g->getCulture();
$files = $g->getLocalizedResource('path/to/Home.page', 'en_US');
```

## Gotchas
- Initialize `TGlobalization` before any translation call (module order matters).
- Culture strings are POSIX internally; a value that matches no ICU locale silently falls back in [CultureInfo](./core/CultureInfo.md).
- `TranslateDefaultCulture=false` avoids a translation round trip when displaying in the default language.

## Change Log
- 4.3.3 — Missing or non-namespace translation `source` raises `globalization_source_required`/`globalization_source_invalid` (it raised an untranslated message, or passed `null` on); `getTranslationCatalogue()` and the `Translation` config reads tolerate absent keys.
