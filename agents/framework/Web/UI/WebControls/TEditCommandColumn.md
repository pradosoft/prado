# Web/UI/WebControls/TEditCommandColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TEditCommandColumn`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TEditCommandColumn.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TEditCommandColumn extends `TDataGridColumn` (since 3.0). Item, AlternatingItem and SelectedItem cells get an Edit button (command `Edit`). EditItem cells get Update and Cancel buttons (commands `Update`, `Cancel`) separated by `&nbsp;`; they are registered as `EditButton`, `UpdateButton` and `CancelButton`.

## Properties

All are viewstate-backed.

- `ButtonType` ([`TButtonColumnType`](./TButtonColumnType.md), default `LinkButton`).
- `EditText` (default `'Edit'`), `UpdateText` (default `'Update'`), `CancelText` (default `'Cancel'`).
- `EditImageUrl` / `UpdateImageUrl` / `CancelImageUrl` (default `''`) - Used when `ButtonType` is `ImageButton`.
- `CausesValidation` (bool, default `true`) and `ValidationGroup` (default `''`) - Apply to the Update button only; Edit and Cancel never cause validation.

## Methods

- `initializeCell()` - Creates the buttons for the row state.
- `createButton($commandName, $text, $causesValidation, $validationGroup)` - Protected factory for the button.

## See Also

- [TDataGridColumn](./TDataGridColumn.md)
