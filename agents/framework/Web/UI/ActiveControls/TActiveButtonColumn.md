# Web/UI/ActiveControls/TActiveButtonColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveButtonColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveButtonColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TButtonColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). Creates [TActiveLinkButton](./TActiveLinkButton.md), [TActiveButton](./TActiveButton.md), or [TActiveImageButton](./TActiveImageButton.md) based on button type for each row.

## Key Properties/Methods

- `initializeCell($cell, $columnIndex, $itemType)` - For Item, AlternatingItem, SelectedItem and EditItem cells, creates `TActiveLinkButton` (`ButtonType` LinkButton), `TActiveButton` (PushButton) or `TActiveImageButton` (ImageButton, which also gets `ImageUrl` and a tooltip from `Text`). It copies `Text`, `CommandName`, `CausesValidation` and `ValidationGroup` to the button, registers it on the cell as object `Button`, and attaches `dataBindColumn` to `OnDataBinding` when `DataTextField` (or, for image buttons, `DataImageUrlField`) is set. Other cell types fall back to the parent.

Declaration: `class TActiveButtonColumn extends TButtonColumn`, since 3.1.9.

## See Also

- `TButtonColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveLinkButton](./TActiveLinkButton.md)
