# Web/UI/WebControls/TTableCellCollection

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTableCellCollection`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTableCellCollection.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTableCellCollection maintains a list of table cells belonging to a TTableRow. It extends TControlCollection and ensures only TTableCell instances can be added.

## Key Properties/Methods

- `insertAt($index, $item)` - Inserts a TTableCell at specified position; throws `TInvalidDataTypeException` (`tablecellcollection_tablecell_required`) for any other item type

## See Also

- [TTableRow](./TTableRow.md)
- [TTableCell](./TTableCell.md)
