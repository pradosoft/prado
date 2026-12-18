# Web/UI/WebControls/TCheckBoxList

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TCheckBoxList`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TCheckBoxList.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TCheckBoxList displays a list of checkboxes on a Web page. Supports multiple selection and various layout options.

## Rendering
`RepeatLayout` defaults to `Table`. `getTagName()` (protected, @since 4.3.3) returns `table` for the `Table` layout and `span` otherwise.

- **`Raw` layout:** the list is wrapped in a `<span>` that carries the control's `id`, and, when there are items, the control's HTML attributes (CSS class, style, tool tip, custom attributes, `disabled`, and the postback client script registration). `Table` and `Flow` layouts render the attributes on the container that `TRepeatInfo` writes.
- `AccessKey` and `TabIndex` are not rendered on the container. They are copied to each repeated checkbox, and `render()` restores them on the list control after rendering (the control's `TabIndex` is no longer left at `0`).
- The postback client class registration is part of `addAttributesToRender()`, so `render()` no longer registers it separately; the client options include `IdSeparator` (the configurable control ID separator, see [`TControl`](../TControl.md)).

## Key Properties/Methods

- `RepeatLayout` - How items are displayed (Table, Flow, Raw)
- `RepeatColumns` - Number of columns for display
- `RepeatDirection` - Vertical or Horizontal traversal
- `CellPadding` / `CellSpacing` - Table cell formatting
- `TextAlign` - Alignment of text next to checkboxes
- `Items` - Collection of list items
- `SelectedIndices` - Indices of selected items
- `SelectedValues` - Values of selected items

## See Also

- [TListControl](./TListControl.md)
- [TCheckBoxItem](./TCheckBoxItem.md)
