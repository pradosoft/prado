# Web/UI/WebControls/TBoundColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TBoundColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TBoundColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TBoundColumn extends `TDataGridColumn` (since 3.0). It binds one data field to a cell in item rows: static text by default, or a custom renderer. In edit mode it shows a `TTextBox` unless the column is read-only.

## Properties

All are viewstate-backed.

- `DataField` (string, default `''`) - Field or property of the row data to display. When empty, the whole data item is displayed.
- `DataFormatString` (string, default `''`) - Format string applied through `formatDataValue()`.
- `ReadOnly` (bool, default `false`) - When `true`, edit-mode rows show the display content instead of an editor.
- `ItemRenderer` (string, default `''`, since 3.1.0) - Class path of the renderer for Item, AlternatingItem and SelectedItem cells (and EditItem cells when `ReadOnly`).
- `EditItemRenderer` (string, default `''`, since 3.1.0) - Class path of the renderer for EditItem cells when not read-only.

## Methods

- `initializeCell($cell, $columnIndex, $itemType)` - For Item/AlternatingItem/SelectedItem types it uses the `ItemRenderer` control (or the cell itself) and attaches `OnDataBinding` to `dataBindColumn`. For EditItem and not `ReadOnly`, it adds the `EditItemRenderer` control (registered as `EditControl`) or a `TTextBox` (registered as `TextBox`). Other item types fall through to the parent.
- `dataBindColumn($sender, $param)` - Reads the row data from the sender's naming container, formats it and calls `setData()` on the sender.

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
- [TDataGrid](./TDataGrid.md)
