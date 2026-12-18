# Web/UI/ActiveControls/TActiveCheckBoxColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveCheckBoxColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveCheckBoxColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TCheckBoxColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). Creates [TActiveCheckBox](./TActiveCheckBox.md) controls in cells. If sorting is allowed, replaces header links/buttons with active controls.

## Key Properties/Methods

- `initializeCell($cell, $columnIndex, $itemType)` - For Item, AlternatingItem, SelectedItem and EditItem cells, adds a `TActiveCheckBox` (disabled when `ReadOnly` is true or the item is not in EditItem mode), centers the cell, registers the box as object `CheckBox`, and attaches `dataBindColumn` to `OnDataBinding` when `DataField` is set. Other cell types use the parent.
- `initializeHeaderCell($cell, $columnIndex)` (protected) - Same header logic as [TActiveBoundColumn](./TActiveBoundColumn.md): active sort buttons (`TActiveImageButton` or `TActiveLinkButton`) when sorting is allowed, `TActiveImage` or text otherwise

Declaration: `class TActiveCheckBoxColumn extends TCheckBoxColumn`, since 3.1.9.

## See Also

- `TCheckBoxColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveCheckBox](./TActiveCheckBox.md)
