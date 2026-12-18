# Web/UI/WebControls/TDataGridPager

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataGridPager`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataGridPager.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TDataGridPager extends `TPanel` and implements `INamingContainer` (since 3.0). The TDataGrid creates it for paging and raises `onPagerCreated` with a [`TDataGridPagerEventParameter`](./TDataGridPagerEventParameter.md).

## Methods

- `__construct($dataGrid)` - Stores the owning grid.
- `getDataGrid()` - The owning `TDataGrid`.
- `getItemType()` - Always `TListItemType::Pager`.
- `bubbleEvent($sender, $param)` - Wraps a `TCommandEventParameter` in a `TDataGridCommandEventParameter` (with the pager as item), re-bubbles it and returns `true`; any other parameter returns `false`.

## See Also

- [TDataGrid](./TDataGrid.md)
