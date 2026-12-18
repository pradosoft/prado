# Web/UI/WebControls/TListControl

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TListControl`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TListControl.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TListControl is the base class for list controls like TListBox, TDropDownList, TCheckBoxList, and TRadioButtonList. It manages items, selections, data binding, and auto-postback behavior.

## Key Properties/Methods

- `getItems()` - Returns the TListItemCollection
- `getSelectedIndex()` / `setSelectedIndex()` - Gets or sets zero-based selected index
- `getSelectedItem()` - Gets the selected TListItem
- `getSelectedValue()` / `setSelectedValue()` - Gets or sets selected item value
- `getSelectedValues()` / `setSelectedValues()` - Gets or sets array of selected values (multi-select)
- `getSelectedIndices()` / `setSelectedIndices()` - Gets or sets array of selected indices
- `clearSelection()` - Clears all selections, including one set before databinding
- `__clone()` - Deep-copies the `Items` (@since 4.3.3)
- `getAutoPostBack()` / `setAutoPostBack()` - Gets or sets auto postback on change
- `getCausesValidation()` / `setCausesValidation()` - Gets or sets whether validation triggers on postback
- `getValidationGroup()` / `setValidationGroup()` - Gets or sets validation group
- `getDataSource()` / `setDataSource()` - Gets or sets data source for items
- `getDataTextField()` / `setDataTextField()` - Gets or sets data field for item text
- `getDataValueField()` / `setDataValueField()` - Gets or sets data field for item value
- `getDataTextFormatString()` / `setDataTextFormatString()` - Gets or sets text format string
- `getDataGroupField()` / `setDataGroupField()` - Gets or sets data field for item grouping
- `getPromptText()` / `setPromptText()` - Gets or sets prompt text for first item
- `getPromptValue()` / `setPromptValue()` - Gets or sets prompt selection value
- `getAppendDataBoundItems()` / `setAppendDataBoundItems()` - Gets or sets whether to append items on databind
- `onSelectedIndexChanged()` - Raises OnSelectedIndexChanged event
- `onTextChanged()` - Raises OnTextChanged event
- `dataBind()` - Binds data source to items

## See Also

- [TDataBoundControl](./TDataBoundControl.md)
- [TListItem](./TListItem.md)
- [TListSelectionMode](./TListSelectionMode.md)

## Change Log

- 4.3.3 — `__clone()` deep-copies the items so a clone selects independently.
- 4.3.3 — `clearSelection()` also clears a selection set before databinding.
- 4.3.3 — A data-bound expression error is reported as `TInvalidDataValueException` (`listcontrol_expression_invalid`) with the original `\Throwable` attached.
- 4.3.3 — The `multiple` attribute is rendered only for a multi-select list whose tag is `select` (a check box list no longer renders it).
