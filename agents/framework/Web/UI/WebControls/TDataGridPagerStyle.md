# Web/UI/WebControls/TDataGridPagerStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataGridPagerStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataGridPagerStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TDataGridPagerStyle specifies styles and properties for datagrid pager display.

## Key Properties/Methods

Every property is nullable internally so that `mergeWith()` and `copyFrom()` can tell "unset" from an explicit value; the getters return the defaults below.

| Property | Default | Notes |
|---|---|---|
| `Mode` | `NextPrev` | `TDataGridPagerMode`: `NextPrev` or `Numeric` |
| `ButtonType` | `LinkButton` | `TDataGridPagerButtonType`: `LinkButton` or `PushButton` |
| `Position` | `Bottom` | `TDataGridPagerPosition`: `Bottom`, `Top`, or `TopAndBottom` |
| `Visible` | `true` | Hides the pager when `false` |
| `PageButtonCount` | `10` | Maximum numeric page buttons |
| `NextPageText` / `PrevPageText` | `>` / `<` | `NextPrev` button text |
| `FirstPageText` / `LastPageText` | `<<` / `>>` | First/last button text in both modes; an empty text omits the button |

`reset()`, `copyFrom()`, and `mergeWith()` handle all of these, including `FirstPageText` and `LastPageText`. The default texts are HTML-encoded by [`TDataGrid`](TDataGrid.md) when it renders them as link buttons.

## Change Log

- 4.3.3 — `reset()`, `copyFrom()`, and `mergeWith()` include `FirstPageText` and `LastPageText`.

## See Also

- [TPanelStyle](./TPanelStyle.md)
