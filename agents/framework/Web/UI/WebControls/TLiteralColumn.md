# Web/UI/WebControls/TLiteralColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TLiteralColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TLiteralColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TLiteralColumn extends `TDataGridColumn` (`@since 3.0.5`) and represents a static text column bound to a field in a data source. Cells in Item, AlternatingItem, EditItem, and SelectedItem rows display formatted text from the data field, or static `Text` if no data field is specified. Other row types (header, footer, and so on) use the parent column's behavior.

## Key Properties/Methods

- `getDataField()` / `setDataField()` - Field name from the data source; default `''`
- `getDataFormatString()` / `setDataFormatString()` - Format string for the displayed value; default `''`
- `getText()` / `setText()` - Static text used when `DataField` is empty; default `''`
- `getEncode()` / `setEncode()` - Whether the text is HTML-encoded (`THttpUtility::htmlEncode`); default `false` (also applies to static `Text`)
- `initializeCell($cell, $columnIndex, $itemType)` - For content rows, attaches `dataBindColumn` to the cell's `OnDataBinding` when `DataField` is set, otherwise writes the (optionally encoded) static text
- `dataBindColumn($sender, $param)` - Reads the field value from the item's data, applies the format string, and sets the cell text

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
- [TListItemType](./TListItemType.md)
