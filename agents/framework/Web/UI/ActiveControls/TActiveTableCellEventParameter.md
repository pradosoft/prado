# Web/UI/ActiveControls/TActiveTableCellEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveTableCellEventParameter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveTableCellEventParameter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Event parameter for [TActiveTableCell](./TActiveTableCell.md) callbacks. Extends [TCallbackEventParameter](./TCallbackEventParameter.md) with `SelectedCellIndex` property indicating the zero-based index of the selected cell.

## Key Properties/Methods

- `__construct($response, $parameter, $index = -1)` - Passes `$response` and `$parameter` to the parent and stores the cell index
- `getSelectedCellIndex()` - Returns the zero-based index of the cell within the parent row's cell collection; `-1` by default

Since 3.1.9.

## See Also

- [TCallbackEventParameter](./TCallbackEventParameter.md), [TActiveTableCell](./TActiveTableCell.md)
