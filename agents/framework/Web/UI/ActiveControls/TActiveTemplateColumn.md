# Web/UI/ActiveControls/TActiveTemplateColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveTemplateColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveTemplateColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TTemplateColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). If sorting is allowed, replaces header links/buttons with active controls ([TActiveLinkButton](./TActiveLinkButton.md), [TActiveImageButton](./TActiveImageButton.md)) instead of regular postback controls.

`class TActiveTemplateColumn extends TTemplateColumn`, since 3.1.9. It overrides only the protected `initializeHeaderCell()` with the same active sort-header logic as [TActiveBoundColumn](./TActiveBoundColumn.md).

## See Also

- `TTemplateColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveBoundColumn](./TActiveBoundColumn.md)
