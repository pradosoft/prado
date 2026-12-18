# Web/UI/WebControls/TTableCell

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTableCell`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTableCell.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTableCell extends `TWebControl`, implements `IDataRenderer`, and displays a table cell (td element) on a Web page. Content can be set via the Text property or child controls; when both are empty, `&nbsp;` is rendered. `Text` is written without encoding. Alignment and wrap are delegated to a `TTableItemStyle` (created by `createStyle()`).

## Key Properties/Methods

- `getHorizontalAlign()` / `setHorizontalAlign(string)` - `THorizontalAlign` value; default `'NotSet'`
- `getVerticalAlign()` / `setVerticalAlign(string)` - `TVerticalAlign` value (`NotSet`, `Top`, `Bottom`, `Middle`); default `'NotSet'`
- `getColumnSpan()` / `setColumnSpan(int)` - Number of columns to span; default `0` (the `colspan` attribute is rendered only when greater than 0)
- `getRowSpan()` / `setRowSpan(int)` - Number of rows to span; default `0` (the `rowspan` attribute is rendered only when greater than 0)
- `getWrap()` / `setWrap(bool)` - Whether text wraps; default `true`
- `getText()` / `setText(string)` - Cell text content; default `''`
- `getData()` / `setData($value)` - `IDataRenderer` implementation; aliases `Text` (`@since 3.1.0`)

## See Also

- [TTableRow](./TTableRow.md)
- [TTableItemStyle](./TTableItemStyle.md)
- [TTableHeaderCell](./TTableHeaderCell.md)
- [THorizontalAlign](./THorizontalAlign.md)
- [TVerticalAlign](./TVerticalAlign.md)
