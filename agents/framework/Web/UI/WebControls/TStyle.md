# Web/UI/WebControls/TStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TStyle encapsulates CSS style properties applied to a control. It manages five distinct stores: named CSS fields (`_fields`), a lazy-created `TFont` object (`_font`), a CSS class name (`_class`), a raw custom style string (`_customStyle`), and a logical display style (`_displayStyle`).

## Render Order

`addAttributesToRender` emits in this order (lowest to highest priority):
1. Custom style string (parsed field by field)
2. Named fields from `getRenderStyleFields()`
3. Font CSS from `TFont::addAttributesToRender`
4. CSS class as `class=` attribute

## copyFrom vs mergeWith

- **`copyFrom`** — source wins. Each source field overwrites the target field; source `_class` and `_customStyle` replace target values when non-null.
- **`mergeWith`** — target wins. Source fields fill in only what the target lacks; target keeps its own values when already set.

## Key Properties/Methods

- `getBackColor()` / `setBackColor($value)` - Background color
- `getBorderColor()` / `setBorderColor($value)` - Border color
- `getBorderStyle()` / `setBorderStyle($value)` - Border style
- `getBorderWidth()` / `setBorderWidth($value)` - Border width
- `getBorderRadius()` / `setBorderRadius($value)` - Border radius
- `getCssClass()` / `setCssClass($value)` - CSS class name
- `getHasCssClass(): bool` - Whether CSS class has been explicitly set (@since 4.3.3)
- `getFont()` - Returns TFont object (lazy-created)
- `getHasFont(): bool` - Whether a TFont instance has been set (@since 4.3.3)
- `getForeColor()` / `setForeColor($value)` - Foreground color
- `getHeight()` / `setHeight($value)` - Height
- `getWidth()` / `setWidth($value)` - Width
- `getCustomStyle()` / `setCustomStyle($value)` - Custom CSS style string
- `getHasCustomStyle(): bool` - Whether a custom style string has been set (@since 4.3.3)
- `getDisplayStyle()` / `setDisplayStyle($value)` - Display style (`TDisplayStyle::Fixed` is the default, @since 4.3.3)
- `getStyleField($name)` / `setStyleField($name, $value)` / `clearStyleField($name)` - Individual CSS property fields. Array syntax supported: `$style['margin'] = '10px'`.
- `getHasStyleFields(): bool` - Whether any named CSS property has been set (@since 4.3.3)
- `reset()` - Resets all state to constructor defaults (including `_displayStyle → DEFAULT_DISPLAY_STYLE`)
- `copyFrom($style)` - Copies from another style (source wins)
- `mergeWith($style)` - Merges with another style (target wins)
- `addAttributesToRender($writer)` - Adds CSS attributes to renderer

## Subclass Hooks

- `DEFAULT_DISPLAY_STYLE` — the default `TDisplayStyle`, overridable in subclasses through late static binding. `reset()` and `__wakeup()` restore `_displayStyle` to it when it is missing from serialized data (@since 4.3.3).
- `getRenderStyleFields(): array` — protected; returns the named CSS fields that `addAttributesToRender()` writes (@since 4.3.3). The base implementation returns `getStyleFields()`. A subclass merges CSS derived from its own properties with `array_merge()` (see [`TPanelStyle`](./TPanelStyle.md)), so rendering never writes back into the style's own fields.
- `setFont(TFont $font)` and `newFont(): TFont` — protected; subclasses customize the lazily created font (@since 4.3.3).

## Change Log

- 4.3.3 — Rendering no longer mutates the style's named fields; derived CSS comes from `getRenderStyleFields()`.

## See Also

- [TWebControl](./TWebControl.md)
- [IStyleable](./IStyleable.md)
- [TFont](./TFont.md)
