# Web/UI/WebControls/TDataGrid

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataGrid`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataGrid.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Tabular data display control with built-in paging, sorting, and inline editing. Renders an HTML `<table>`. Columns can be auto-generated or explicitly defined. Implements `INamingContainer`.

Extends [`TBaseDataList`](./TBaseDataList.md).

## Command Constants

```php
TDataGrid::CMD_SELECT     = 'Select'
TDataGrid::CMD_EDIT       = 'Edit'
TDataGrid::CMD_UPDATE     = 'Update'
TDataGrid::CMD_DELETE     = 'Delete'
TDataGrid::CMD_CANCEL     = 'Cancel'
TDataGrid::CMD_SORT       = 'Sort'
TDataGrid::CMD_PAGE       = 'Page'
TDataGrid::CMD_PAGE_NEXT  = 'Next'
TDataGrid::CMD_PAGE_PREV  = 'Previous'
TDataGrid::CMD_PAGE_FIRST = 'First'
TDataGrid::CMD_PAGE_LAST  = 'Last'
```

## Column Types

| Class | Purpose |
|-------|---------|
| [`TBoundColumn`](TBoundColumn.md) | Binds to a data field; read-only display |
| [`TButtonColumn`](TButtonColumn.md) | Renders a button/link per row (Select, Edit, Delete, Custom) |
| [`TEditCommandColumn`](TEditCommandColumn.md) | Edit/Update/Cancel button group for inline editing |
| [`TCheckBoxColumn`](TCheckBoxColumn.md) | Checkbox column (read-only or editable) |
| [`TDropDownListColumn`](TDropDownListColumn.md) | Drop-down in edit mode |
| [`THyperLinkColumn`](THyperLinkColumn.md) | Hyperlink bound to data fields |
| [`TLiteralColumn`](TLiteralColumn.md) | Literal (optionally encoded) text bound to a data field |
| [`TTemplateColumn`](TTemplateColumn.md) | Custom `ItemTemplate`, `EditItemTemplate`, `HeaderTemplate`, `FooterTemplate` |
| Auto-generated columns | `AutoGenerateColumns=true` generates a `TBoundColumn` per data field in `getAutoColumns()` (prototyping only; not in `Columns`) |

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `DataSource` / `DataSourceID` | mixed | Data to bind |
| `DataKeyField` | string | Field name for data keys (accessible via `getDataKeys()`) |
| `Columns` | TDataGridColumnCollection | Explicit column definitions |
| `AutoGenerateColumns` | bool | Auto-generate columns from data (default: false) |
| `AllowSorting` | bool | Enable sort links in column headers |
| `AllowPaging` | bool | Enable pagination |
| `PageSize` | int | Items per page (default: 10) |
| `CurrentPageIndex` | int | Zero-based current page |
| `VirtualItemCount` | int | Total item count for custom paging |
| `AllowCustomPaging` | bool | Enable server-side paging (sets `VirtualItemCount`) |
| `EditItemIndex` | int | Row index in edit mode (-1 = none) |
| `SelectedItemIndex` | int | Row index selected (-1 = none) |
| `ShowHeader` | bool | Show column headers (default: true) |
| `ShowFooter` | bool | Show column footers (default: false) |
| `Caption` / `CaptionAlign` | string / `TTableCaptionAlign` | Table caption text and alignment. `Top`/`Bottom` render `caption-side`; `Left`/`Right` render `caption-side: top` plus `text-align` (CSS has no left/right caption side) |
| `BackImageUrl` | string | Table background image |
| `EmptyTemplate` | ITemplate | Rendered when no data |

## Style Properties

`ItemStyle`, `AlternatingItemStyle`, `SelectedItemStyle`, `EditItemStyle`, `HeaderStyle`, `FooterStyle`, `PagerStyle`, `TableHeadStyle`, `TableBodyStyle`, `TableFootStyle`

## Events

| Event | When |
|-------|------|
| `OnItemCreated` | After a row control is created |
| `OnItemDataBound` | After a row is data-bound |
| `OnEditCommand` | User clicks Edit button |
| `OnUpdateCommand` | User clicks Update button |
| `OnDeleteCommand` | User clicks Delete button |
| `OnCancelCommand` | User clicks Cancel button |
| `OnItemCommand` | Any button command (generic) |
| `OnSelectedIndexChanged` | A `Select` command from an item changes `SelectedItemIndex` (declared by `TBaseDataList`) |
| `OnSortCommand` | User clicks a sortable column header |
| `OnPageIndexChanged` | User navigates to a different page |
| `OnPagerCreated` | After pager row is created |

## Key Methods

```php
$grid->dataBind(): void                   // bind data and render
$grid->getItems(): TDataGridItemCollection // all data rows
$grid->getItemCount(): int
$grid->getColumns(): TDataGridColumnCollection
$grid->getAutoColumns(): TDataGridColumnCollection  // auto-generated columns
$grid->getHeader(): ?TDataGridItem
$grid->getFooter(): ?TDataGridItem
$grid->getTopPager(): ?TDataGridItem
$grid->getBottomPager(): ?TDataGridItem
$grid->getSelectedItem(): ?TDataGridItem
$grid->getEditItem(): ?TDataGridItem
```

## Paging

```php
// Standard paging (loads all data, slices per page):
$grid->AllowPaging = true;
$grid->PageSize = 20;
$grid->CurrentPageIndex = 0;

// Custom paging (supply only one page of data):
$grid->AllowCustomPaging = true;
$grid->VirtualItemCount = 500;   // total records in DB
$grid->PageSize = 20;
// In OnPageIndexChanged: re-query DB for the new page
```

## Inline Editing Pattern

```php
// In template:
// <com:TDataGrid OnEditCommand="editRow" OnUpdateCommand="updateRow"
//                OnCancelCommand="cancelRow" OnDeleteCommand="deleteRow">

protected function editRow($sender, $param)
{
    $this->grid->EditItemIndex = $param->Item->ItemIndex;
    $this->loadData();
}

protected function updateRow($sender, $param)
{
    $item = $param->Item;
    // read from $item->Cells[1]->Controls[0] etc.
    $this->grid->EditItemIndex = -1;
    $this->loadData();
}
```

## Patterns & Gotchas

- **Always re-bind on postback events** — sorting, paging, edit, and update handlers must call `dataBind()` after updating state.
- **`AutoGenerateColumns=true`** — for prototyping only; disables sorting, custom rendering, and editing support.
- **`DataKeyField`** — important for identifying the correct record on update/delete. Access via `$grid->getDataKeys()[$item->ItemIndex]`.
- **Column order** — columns render in the order they appear in the `<Columns>` block (or in the data for auto-generated).
- **Pager position** — `PagerStyle.Position` (`Top`/`Bottom`) and `PagerStyle.Visible` control where the pager row appears. Both a top and a bottom pager can be shown at once.
- **Pager button text** — the default page texts (`<`, `>`, `<<`, `>>`) are HTML-encoded in link button pagers via `encodeDefaultPagerText()`; any other text renders as HTML, like `TLinkButton` text. @since 4.3.3
- **`select` command from a pager** — a `Select` command raised by a pager selects no item; only an item command changes the selected item.
- **Item style inheritance** — `AlternatingItemStyle` inherits `ItemStyle`, and `EditItemStyle` inherits `SelectedItemStyle`. A selected or edited item also receives `ItemStyle` (even item index) or `AlternatingItemStyle` (odd), so its striping matches the rows around it. The parity uses the item's index, which stays consistent across pages.
- **Item types after index changes** — `SelectedItemIndex` restores the previous selected item to `Item`/`AlternatingItem` and marks the new one `SelectedItem`, leaving an edit item as `EditItem`. `EditItemIndex` returns the previous edit item to `SelectedItem` when it is the selected item, otherwise to `Item`/`AlternatingItem`. Both update live items without a rebind.
- **Cell grouping** — with `EnableCellGrouping` on a column, adjacent item cells with equal text are merged by increasing the first cell's `RowSpan` and hiding the rest (private `groupCells()`).

## Change Log

- 4.3.3 — Default pager texts (`<`, `>`, `<<`, `>>`) are HTML-encoded.
- 4.3.3 — A `Select` command from a pager no longer selects an item or raises `OnSelectedIndexChanged`.
- 4.3.3 — Selected and edit items receive the style of their alternation parity.
- 4.3.3 — Clearing `EditItemIndex` on the selected item restores its `SelectedItem` type.
- 4.3.3 — `CaptionAlign` Left/Right render valid CSS.
