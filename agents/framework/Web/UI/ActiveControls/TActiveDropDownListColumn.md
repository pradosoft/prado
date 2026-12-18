# Web/UI/ActiveControls/TActiveDropDownListColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDropDownListColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDropDownListColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TDropDownListColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). If sorting is allowed, replaces header links/buttons with active controls.

`class TActiveDropDownListColumn extends TDropDownListColumn`, since 3.1.9. It overrides only the protected `initializeHeaderCell()` with the same active sort-header logic as [TActiveBoundColumn](./TActiveBoundColumn.md) (the image button and image get alternate text from `HeaderText` but no tooltip).

## See Also

- `TDropDownListColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveBoundColumn](./TActiveBoundColumn.md)
