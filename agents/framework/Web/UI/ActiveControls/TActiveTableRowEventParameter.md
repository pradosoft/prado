# Web/UI/ActiveControls/TActiveTableRowEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveTableRowEventParameter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveTableRowEventParameter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Event parameter for [TActiveTableRow](./TActiveTableRow.md) callbacks. Extends [TCallbackEventParameter](./TCallbackEventParameter.md) with `SelectedRowIndex` property indicating the zero-based index of the selected row.

## Key Properties/Methods

- `__construct($response, $parameter, $index = -1)` - Passes `$response` and `$parameter` to the parent and stores the row index
- `getSelectedRowIndex()` - Returns the zero-based index of the row within the parent table's row collection; `-1` by default

Since 3.1.9.

## See Also

- [TCallbackEventParameter](./TCallbackEventParameter.md), [TActiveTableRow](./TActiveTableRow.md)
