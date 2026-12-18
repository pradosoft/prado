# Web/UI/WebControls/TDataGridCommandEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataGridCommandEventParameter`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataGridCommandEventParameter.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TDataGridCommandEventParameter extends `TCommandEventParameter` (since 3.0). It is the parameter of `TDataGrid::onItemCommand`, created when a command bubbles up from an item (`TDataGridItem`) or from the pager (`TDataGridPager`, which passes itself as the item).

## Methods

- `getItem()` - The `TDataGridItem` (or pager) responsible for the event.
- `getCommandSource()` - The control that originally raised the command.

## See Also

- [TDataGrid](./TDataGrid.md)
- [TDataGridPager](./TDataGridPager.md)
