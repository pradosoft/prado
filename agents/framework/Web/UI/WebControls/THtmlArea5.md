# Web/UI/WebControls/THtmlArea5

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`THtmlArea5`**

## Class Info
**Location:** `framework/Web/UI/WebControls/THtmlArea5.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
THtmlArea5 wraps TinyMCE version 5 to provide a WYSIWYG HTML text editor. It is a substitute for THtmlArea (based on TinyMCE v3/v4) and provides visual editing capabilities with configurable options.

## Key Properties/Methods

- `getTextMode()` - Always returns 'MultiLine'
- `getEnableVisualEdit()` / `setEnableVisualEdit()` - Gets or sets whether to show WYSIWYG editor (default true)
- `getCulture()` / `setCulture()` - Gets or sets language/culture for the editor
- `getOptions()` / `setOptions()` - Gets or sets TinyMCE configuration options
- `getCustomPluginPath()` / `setCustomPluginPath()` - Gets or sets path to custom plugins
- `getAvailableLanguages()` - Returns list of available language files
- `getAvailablePlugins()` - Returns list of available plugins
- `getAvailableThemes()` - Returns list of available themes

The lists come from the `Vendor\pradosoft\tinymce-langs\langs` (`.js` files), `Vendor\bower-asset\tinymce\plugins`, and `Vendor\bower-asset\tinymce\themes` folders through the protected `scanAssetNames($namespace)` (@since 4.3.3), once per process.

## See Also

- [TTextBox](./TTextBox.md)
- [THtmlArea](./THtmlArea.md)

## Change Log

- 4.3.3 — The available languages, plugins, and themes lists tolerate a missing TinyMCE asset folder (they are empty) instead of failing in `scandir()`.
