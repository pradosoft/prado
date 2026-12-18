# Web/UI/WebControls/TTableItemStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTableItemStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTableItemStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTableItemStyle represents the CSS style specific for HTML table items (td/th). It extends TStyle and adds horizontal/vertical alignment and text wrapping properties.

## Key Properties/Methods

- `getHorizontalAlign()` / `setHorizontalAlign(THorizontalAlign)` - Horizontal alignment
- `getVerticalAlign()` / `setVerticalAlign(TVerticalAlign)` - Vertical alignment
- `getWrap()` / `setWrap(bool)` - Whether content wraps
- `addAttributesToRender($writer)` - Renders style attributes
- `copyFrom($style)` / `mergeWith($style)` - Source wins / target wins, as in [`TStyle`](./TStyle.md); alignment and wrap are unset (`null`) until assigned

The alignment properties are deprecated; use the CSS `text-align` and `vertical-align` properties.

## See Also

- [TStyle](./TStyle.md)
- [TTableCell](./TTableCell.md)

## Change Log

- 4.3.3 — `copyFrom()` overwrites `HorizontalAlign`, `VerticalAlign`, and `Wrap` with the source's set values, and `mergeWith()` only fills unset ones (the two were swapped).
