# Web/UI/ActiveControls/TActiveLiteralColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveLiteralColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveLiteralColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TLiteralColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). If sorting is allowed, replaces header links/buttons with active controls.

`class TActiveLiteralColumn extends TLiteralColumn`, since 3.1.9. It overrides only the protected `initializeHeaderCell()` with the same active sort-header logic as [TActiveBoundColumn](./TActiveBoundColumn.md) (including the tooltip).

## See Also

- `TLiteralColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveBoundColumn](./TActiveBoundColumn.md)
