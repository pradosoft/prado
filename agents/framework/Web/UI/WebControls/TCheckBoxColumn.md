# Web/UI/WebControls/TCheckBoxColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TCheckBoxColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TCheckBoxColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TCheckBoxColumn extends `TDataGridColumn` (since 3.0). It renders a centered `TCheckBox` in Item, AlternatingItem, SelectedItem and EditItem cells; the checked state comes from the bound data field.

## Properties

- `DataField` (string, default `''`) - Field providing the checked state. When empty, the whole data item is used (cast to bool).
- `ReadOnly` (bool, default `false`) - When `true`, the checkbox is disabled in edit mode.

## Methods

- `initializeCell()` - Adds the checkbox (registered as `CheckBox`); it is enabled only on EditItem rows of a non-read-only column. `OnDataBinding` is attached only when `DataField` is set.
- `dataBindColumn($sender, $param)` - Sets `Checked` from the boolean value of the field.

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
