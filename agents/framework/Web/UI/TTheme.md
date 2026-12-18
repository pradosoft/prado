# Web/UI/TTheme

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TTheme`**

## Class Info
**Location:** `framework/Web/UI/TTheme.php`
**Namespace:** `Prado\Web\UI`

## Overview
TTheme represents a particular theme as a collection of control skins stored in a directory. Each `.skin` file under the theme directory is parsed and saved as control skins. Skins apply initial property values to controls based on their class name and SkinID. TTheme supports caching to save parsing time and handles RTL CSS file prioritization for right-to-left languages.

**Implements:** `ITheme`
**Extends:** `TApplicationComponent`

## Constants

| Constant | Value | Description |
|---|---|---|
| `THEME_CACHE_PREFIX` | `'prado:theme:'` | Prefix for application cache keys storing parsed theme data |
| `SKIN_FILE_EXT` | `'.skin'` | Extension for skin files |

## Key Properties/Methods

- `Name` — Theme directory name (basename of the theme path)
- `BaseUrl` — URL to the theme folder, trailing `/` stripped
- `BasePath` — Absolute filesystem path to the theme folder
- `Skins` — Array of skins indexed by control class and SkinID (the default skin has ID `0`)
- `StyleSheetFiles` — Sorted list of CSS file URLs in the theme
- `JavaScriptFiles` — Sorted list of JS file URLs in the theme
- `applySkin($control): bool` — Applies a skin to a control based on its class and SkinID; returns whether a skin was found. Plain values go through the property setter (a read-only or undefined simple property throws `theme_property_readonly` / `theme_property_undefined`); expression (`<%= %>`) values are evaluated, asset (`<%~ %>`) values are prefixed with the theme URL, and parameter, localization, and template values are resolved, all applied through `setSubProperty()`; databinding values are bound with `bindProperty()`.

The constructor reads the theme directory once: CSS and JS file URLs are joined with `/`, and each `.skin` file is parsed with [TSkinTemplate](./TSkinTemplate.md). A skin entry takes its SkinID from the `skinid` attribute value.

## Caching

TTheme uses the application cache (`getApplication()->getCache()`) to store `[$skins, $cssFiles, $jsFiles, $timestamp]`. `loadCachedTheme()` (@since 4.3.3) restores a cache entry. In `Performance` mode the timestamp check is skipped entirely and the cached lists are used as they are. Otherwise the CSS and JS lists are re-read from the directory (a missing directory throws `TIOException('theme_path_inexistent')`), and the cache is stale when any skin file is newer than the cached timestamp, in which case the theme is parsed again and re-cached. The RTL filtering and `dyThemeProcess` run for every theme after it is read or restored, so every culture sees its own CSS list.

## RTL Support

All CSS files ending in `.*rtl.css` or `.*rtl.(media).css` are removed from the file list initially. If application globalization is active and the current culture is right-to-left, the RTL CSS files are re-added at the **end** of the list so they take priority over the base styles.

## Dynamic Events (behaviors)

| Event | Signature | Description |
|---|---|---|
| `dyThemeConstruct` | `(string $themePath, string $themeUrl)` | Called in constructor after `parent::__construct()` |
| `dyProcessFile` | `(bool $return, string $file)` | Called per directory entry; return `true` to skip a file |
| `dyThemeProcess` | `()` | Called after the files have been scanned or the cached theme restored, and after the RTL CSS filtering |
| `dyCssMediaType` | `(string $return, string $url)` | Allows behaviors to override the CSS media type for a URL |

## Patterns & Gotchas

- **TSkinTemplate is used for skin files** — skin file parsing uses `TSkinTemplate` (which disables class/attribute validation), not `TTemplate`.
- **Nested controls in skins are forbidden** — a skin entry with a non-`-1` parent index throws `TConfigurationException('theme_control_nested')`.
- **Duplicate SkinIDs throw** — same class + SkinID combination in the same theme throws `TConfigurationException('theme_skinid_duplicated')`.
- **Non-existent theme path** — constructor throws `TIOException('theme_path_inexistent')` if the directory cannot be opened.
- **`<%! %>` in a skin** — `applySkin()` evaluates a `<%! %>` init expression like a `<%= %>` expression, just before the control's Init.

## See Also

- [TThemeManager](./TThemeManager.md)
- [TSkinTemplate](./TSkinTemplate.md)
- [ITemplate](./ITemplate.md)

## Change Log

- 4.3.3 — A `.skin` file whose control has a `SkinID` loads (the ID was read from the property array, which raised a `TypeError`), and file URLs are joined with `/` on every platform.
- 4.3.3 — A cached theme is filtered for the current culture and runs `dyThemeProcess`; every culture used the first culture's CSS list.
- 4.3.3 — `applySkin()` applies an expression or asset skin value to the control.
- 4.3.3 — A missing theme directory throws `TIOException`, not a PHP warning.
- 4.3.3 — `applySkin()` applies a `<%! %>` init expression of a skin; it threw `theme_tag_unexpected`.
