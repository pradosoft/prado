# Web/UI/WebControls/TFont

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TFont`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TFont.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TFont extends `TComponent` (since 3.0) and encapsulates CSS style fields related to font settings. It provides properties for font name, size, and style attributes like bold, italic, underline, overline, and strikeout.

## Key Properties/Methods

- `getBold()` / `setBold()` - Gets or sets whether font is bold
- `getItalic()` / `setItalic()` - Gets or sets whether font is italic
- `getSize()` / `setSize()` - Gets or sets font size
- `getName()` / `setName()` - Gets or sets font name (family)
- `getUnderline()` / `setUnderline()` - Gets or sets underline style
- `getOverline()` / `setOverline()` - Gets or sets overline style
- `getStrikeout()` / `setStrikeout()` - Gets or sets strikeout style
- `getIsEmpty()` - Returns whether no font field has been set
- Size and Name are strings (default `''`); the style flags default to `false` and are tracked together with `IS_SET_*` flag constants so that `mergeWith()` and `copyFrom()` handle only set fields
- `reset()` - Clears the font (flags, name and size)
- `mergeWith($font)` - Copies only the fields that are not yet set here from `$font`
- `copyFrom($font)` - Overwrites fields with every field that is set in `$font`
- `toString()` - Returns the CSS style string (`font-weight`, `font-style`, `text-decoration`, `font-size`, `font-family`)
- `addAttributesToRender()` - Adds CSS attributes to renderer

## See Also

- [TWebControl](./TWebControl.md)
