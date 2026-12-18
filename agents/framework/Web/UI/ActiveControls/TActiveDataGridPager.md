# Web/UI/ActiveControls/TActiveDataGridPager

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDataGridPager`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDataGridPager.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Specialized pager for [TActiveDataGrid](./TActiveDataGrid.md). Provides [TCallbackClientSide](./TCallbackClientSide.md) options for the pager through its ClientSide property.

`class TActiveDataGridPager extends TDataGridPager`, since 3.2.1.

## Key Properties/Methods

- `getClientSide()` - Returns the [TCallbackClientSide](./TCallbackClientSide.md) options for the pager; they are lazily created from an internal [TCallbackOptions](./TCallbackOptions.md) (kept in the protected `$_callbackoptions`)

## See Also

- `TDataGridPager`, [TActiveDataGrid](./TActiveDataGrid.md)
