# Web/UI/WebControls/TTableHeaderRow

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTableHeaderRow`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTableHeaderRow.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTableHeaderRow displays a table header row. It extends TTableRow and always returns 'Header' for getTableSection(), making it read-only.

## Key Properties/Methods

- `getTableSection()` - Always returns 'Header'
- `setTableSection($value)` - Always throws `TInvalidOperationException` (`tableheaderrow_tablesection_readonly`)

## See Also

- [TTableRow](./TTableRow.md)
