# Web/UI/ActiveControls/TActiveHyperLinkColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveHyperLinkColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveHyperLinkColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to THyperLinkColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). If sorting is allowed, replaces header links/buttons with active controls.

`class TActiveHyperLinkColumn extends THyperLinkColumn`, since 3.1.9. It overrides only the protected `initializeHeaderCell()` with the same active sort-header logic as [TActiveBoundColumn](./TActiveBoundColumn.md).

## See Also

- `THyperLinkColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveBoundColumn](./TActiveBoundColumn.md)
