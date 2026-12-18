# Web/UI/ActiveControls/TActiveCheckBoxListItem

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveCheckBoxListItem`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveCheckBoxListItem.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Individual checkbox item used within [TActiveCheckBoxList](./TActiveCheckBoxList.md). Extends `TActiveCheckBox` but overrides the protected `renderInputTag($writer, $clientID, $onclick)` to avoid emitting duplicate JavaScript since the parent list handles callback registration; it calls `TCheckBox::renderInputTag()` directly, skipping the `TActiveCheckBox` implementation.

## See Also

- [TActiveCheckBox](./TActiveCheckBox.md), [TActiveCheckBoxList](./TActiveCheckBoxList.md)
