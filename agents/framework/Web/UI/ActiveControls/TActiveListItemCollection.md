# Web/UI/ActiveControls/TActiveListItemCollection

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveListItemCollection`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveListItemCollection.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Allows [TActiveDropDownList](./TActiveDropDownList.md) and [TActiveListBox](./TActiveListBox.md) to add new options during callback response. Tracks changes after OnLoad event and updates client-side list items when modified.

## Key Properties/Methods

- `setControl(IActiveControl $control)` / `getControl()` - The owning active list control
- `insertAt($index, $value)` - Calls the parent and, when `canUpdateClientSide()` is true, marks the list as changed (it does not push to the client immediately)
- `removeAt($index)` - Same change tracking as `insertAt()`
- `getListHasChanged()` - Returns true if items changed after `OnLoad`
- `updateClientSide()` - Sends the items to the client through `getCallbackClient()->setListItems()` and clears the changed flag (the control's adapter calls it from `updateListItems()`)
- `canUpdateClientSide()` (protected) - True when the control's active control can update the client side and the control has loaded

Declaration: `class TActiveListItemCollection extends TListItemCollection`, since 3.1.

## See Also

- `TListItemCollection`, [TActiveDropDownList](./TActiveDropDownList.md), [TActiveListBox](./TActiveListBox.md)
