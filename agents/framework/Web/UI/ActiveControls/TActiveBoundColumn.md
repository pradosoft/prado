# Web/UI/ActiveControls/TActiveBoundColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveBoundColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveBoundColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TBoundColumn for use in [TActiveDataGrid](./TActiveDataGrid.md). If sorting is allowed, replaces header links/buttons with active controls ([TActiveLinkButton](./TActiveLinkButton.md), [TActiveImageButton](./TActiveImageButton.md)).

## Details
Declaration: `class TActiveBoundColumn extends TBoundColumn`, since 3.1.9. It adds no properties; `DataField`, `DataFormatString` and the rest come from `TBoundColumn`. It overrides only the protected `initializeHeaderCell($cell, $columnIndex)`:

- If `HeaderRenderer` is set, the renderer control is used.
- If `AllowSorting` is true: a `TActiveImageButton` when `HeaderImageUrl` is set (alternate text and tooltip are the header text), else a `TActiveLinkButton` when `HeaderText` is not empty; both use `TDataGrid::CMD_SORT` with `SortExpression` as the command parameter and do not cause validation. Otherwise the cell text is `&nbsp;`.
- If sorting is not allowed: a `TActiveImage` when `HeaderImageUrl` is set, else plain header text, else `&nbsp;`.

## See Also

- `TBoundColumn`, [TActiveDataGrid](./TActiveDataGrid.md), [TActiveTemplateColumn](./TActiveTemplateColumn.md)
