# Web/UI/WebControls/TPanelStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TPanelStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TPanelStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TPanelStyle represents the CSS style specific for panel HTML tags. It extends TStyle with panel-specific properties like background image, direction, horizontal alignment, scroll bars, and wrapping.

## Key Properties/Methods

The CSS for these properties is derived at render time through the protected `getRenderStyleFields()` override (`background-image`, `overflow`/`overflow-x`/`overflow-y`, `text-align`, `white-space: nowrap`, `direction`, `box-shadow`); the derived values merge over the style's own named fields without changing them.

- `getBackImageUrl()` / `setBackImageUrl($value)` - Background image URL
- `getDirection()` / `setDirection($value)` - Content direction (TContentDirection)
- `getWrap()` / `setWrap($value)` - Whether content wraps
- `getHorizontalAlign()` / `setHorizontalAlign($value)` - Horizontal alignment (THorizontalAlign)
- `getScrollBars()` / `setScrollBars($value)` - Scroll bar visibility (TScrollBars)
- `getBoxShadow()` / `setBoxShadow($value)` - Box shadow CSS property
- `reset()` - Resets style to default values
- `copyFrom($style)` - Copies style properties from another style
- `mergeWith($style)` - Merges style with another

## See Also

- [TPanel](./TPanel.md)
- [TStyle](./TStyle.md)

## Change Log

- 4.3.3 — `addAttributesToRender()` no longer writes derived CSS (background image, overflow, text-align, white-space, direction, box shadow) into the style's fields, so repeated renders and `copyFrom()`/`mergeWith()` see only what was set.
