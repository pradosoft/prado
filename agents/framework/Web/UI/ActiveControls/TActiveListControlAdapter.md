# Web/UI/ActiveControls/TActiveListControlAdapter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveListControlAdapter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveListControlAdapter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Adapts list controls ([TActiveDropDownList](./TActiveDropDownList.md), [TActiveListBox](./TActiveListBox.md), etc.) to allow client-side selection changes during callback. Manages setSelectedIndex, setSelectedValue, clearSelection, and list item updates.

## Key Properties/Methods

- `setSelectedIndex($index)` - Select item by zero-based index (the prompt item, when present, shifts the offset by one; only indices below the item count, counting the prompt, update the client)
- `setSelectedIndices($indices)` - Select multiple items by index (same prompt offset and range check)
- `setSelectedValue($value)` - Select item by value
- `setSelectedValues($values)` - Select multiple items by value
- `clearSelection()` - Clear all selections
- `updateListItems()` - Update client-side list options

## See Also

- [TActiveControlAdapter](./TActiveControlAdapter.md), `IListControlAdapter`

## Change Log

- 4.3.3 — `setSelectedIndex()` and `setSelectedIndices()` skip an index equal to the item count.
