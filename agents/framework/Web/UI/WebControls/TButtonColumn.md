# Web/UI/WebControls/TButtonColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TButtonColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TButtonColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TButtonColumn extends `TDataGridColumn` (since 3.0). It renders a command button in each Item, AlternatingItem, SelectedItem and EditItem cell. The caption and, for image buttons, the image URL can be static or bound to data fields.

## Properties

All are viewstate-backed.

- `Text` (string, default `''`) - Static caption; also used as the tooltip of image buttons.
- `DataTextField` (string, default `''`) / `DataTextFormatString` (string, default `''`) - Bind the caption to a data field.
- `ImageUrl` (string, default `''`) - Image of an `ImageButton`.
- `DataImageUrlField` / `DataImageUrlFormatString` (string, default `''`) - Bind the image URL to a data field (ImageButton only).
- `ButtonType` ([`TButtonColumnType`](./TButtonColumnType.md), default `LinkButton`) - Creates a `TLinkButton`, `TButton` or `TImageButton`.
- `CommandName` (string, default `''`) - Command name of the button.
- `CausesValidation` (bool, default `true`) and `ValidationGroup` (string, default `''`).

## Methods

- `initializeCell()` - Creates the button and registers it on the cell as `Button`. The `OnDataBinding` handler is attached only when a data text field (or, for image buttons, an image URL field) is set.
- `dataBindColumn($sender, $param)` - Sets the formatted text (and image URL) on the button.

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
- [TButtonColumnType](./TButtonColumnType.md)
