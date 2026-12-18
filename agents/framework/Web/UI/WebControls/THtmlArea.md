# Web/UI/WebControls/THtmlArea

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`THtmlArea`**

## Class Info
**Location:** `framework/Web/UI/WebControls/THtmlArea.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
THtmlArea extends `TTextBox` (since 3.0) and wraps the TinyMCE WYSIWYG editor for rich HTML editing. Displays a visual text editor on Web pages.

## Key Properties/Methods

- `TextMode` - Always 'MultiLine'; the setter throws `TInvalidOperationException` (`htmlarea_textmode_readonly`)
- Constructor sets the default size to 470px wide and 250px high
- `AutoPostBack` - Returns false while `EnableVisualEdit` is true
- `EnableVisualEdit` - Show WYSIWYG editor (default true)
- `Culture` - Editor language/culture, for example `en_AU` (default `''`)
- `Options` - TinyMCE editor options as a string (default `''`)
- `CustomPluginPath` - Path to custom plugins
- `getAvailablePlugins()` / `getAvailableThemes()` - Plugin/theme lists

## See Also

- [TTextBox](./TTextBox.md)
