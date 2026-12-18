# Web/UI/WebControls/TDropDownListColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDropDownListColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDropDownListColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TDropDownListColumn extends `TDataGridColumn` (since 3.0.4). In edit mode it shows a clone of an internal `TDropDownList`; in display mode it shows static text. List items may be declared as `TListItem` objects in the template (`addParsedObject()` ignores other objects and ignores items once state is loaded) or bound from `ListDataSource`. The items are saved to and loaded from viewstate.

## Properties

All string properties default to `''` and are viewstate-backed.

- `DataTextField` / `DataTextFormatString` - Field and format for the cell text in display mode.
- `DataValueField` - Field that selects the dropdown value in edit mode.
- `ReadOnly` (bool, default `false`) - When `true`, EditItem cells show static text.
- `ListDataSource` (mixed) - Delegates to the internal `TDropDownList` data source.
- `ListValueField` / `ListTextField` / `ListTextFormatString` - Value, text and text format of the dropdown items.

## Methods

- `initializeCell()` - Binds the internal list once (when `ListDataSource` is set). EditItem and not read-only: adds a cloned list registered as `DropDownList`. Item types attach `OnDataBinding` only when `DataTextField` or `DataValueField` is set.
- `dataBindColumn($sender, $param)` - Sets the cell text (or the dropdown's selected value) from the data fields.

## See Also

- [TDropDownList](./TDropDownList.md)
- [TDataGridColumn](./TDataGridColumn.md)
- [TListItem](./TListItem.md)
