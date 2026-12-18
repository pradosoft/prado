# Web/UI/WebControls/THyperLinkColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`THyperLinkColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/THyperLinkColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
THyperLinkColumn extends `TDataGridColumn` (since 3.0) and contains hyperlinks for each item in a DataGrid column. Text and URL can be static or bound to data fields.

## Key Properties/Methods

- `Text` - Static link caption
- `NavigateUrl` - Static navigation URL
- `DataTextField` / `DataNavigateUrlField` - Data fields for dynamic values
- `DataTextFormatString` / `DataNavigateUrlFormatString` - Format strings
- `ImageUrl` / `ImageWidth` / `ImageHeight` - Image properties
- `Target` - Target window for links
- All properties are viewstate-backed and default to `''`
- `initializeCell()` - Creates a `THyperLink` in Item, AlternatingItem, SelectedItem and EditItem cells (registered as `HyperLink`); `OnDataBinding` is attached only when a data text or data URL field is set
- `dataBindColumn()` - Binds data to link properties

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
