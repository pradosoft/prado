# Web/UI/ActiveControls/TActiveDataGridPagerEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDataGridPagerEventParameter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDataGridPagerEventParameter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Event parameter for [TActiveDataGrid](./TActiveDataGrid.md) `onPagerCreated` event. Wraps [TActiveDataGridPager](./TActiveDataGridPager.md) to allow event handlers to access the created pager.

## Key Properties/Methods

- `__construct(TActiveDataGridPager $pager)` - Stores the pager and passes it to the parent
- `getPager()` - Inherited from `TDataGridPagerEventParameter`; returns the created [TActiveDataGridPager](./TActiveDataGridPager.md)

`class TActiveDataGridPagerEventParameter extends TDataGridPagerEventParameter`, since 3.2.1.

## See Also

- `TDataGridPagerEventParameter`, [TActiveDataGrid](./TActiveDataGrid.md)
