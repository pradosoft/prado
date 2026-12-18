# Web/UI/ActiveControls/TActiveListBox

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveListBox`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveListBox.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TListBox with AutoPostBack enabled. List items can be added dynamically during callback response. Selection mode can be changed during callback.

## Key Properties/Methods

- `__construct()` - Sets a [TActiveListControlAdapter](./TActiveListControlAdapter.md) as the adapter and sets `AutoPostBack` to true
- `getActiveControl()` - Returns the `TBaseActiveCallbackControl` options; `getClientSide()` returns its [TCallbackClientSide](./TCallbackClientSide.md)
- `createListItemCollection()` (protected) - Creates a [TActiveListItemCollection](./TActiveListItemCollection.md) bound to this control
- `setSelectionMode($value)` - When the value changes and the client side can be updated, toggles the `multiple` attribute and sets the `name` attribute (`ID` or `ID[]`) on the client
- `raiseCallbackEvent($param)` - `ICallbackEventHandler` implementation; calls `onCallback()`
- `onCallback($param)` - Raises `OnCallback` with a `TCallbackEventParameter`
- `onPreRender($param)` - Calls the adapter's `updateListItems()` so list changes made after `OnLoad` reach the client
- `getClientClassName()` (protected) - Returns `Prado.WebUI.TActiveListBox`
- `renderClientControlScript()` (protected) renders nothing; `addAttributesToRender()` (protected) always renders the `id` attribute and, when `AutoPostBack` is true, registers the callback client script

Declaration: `class TActiveListBox extends TListBox implements IActiveControl, ICallbackEventHandler`, since 3.1.

## See Also

- `TListBox`, [TActiveListItemCollection](./TActiveListItemCollection.md), [ICallbackEventHandler](./ICallbackEventHandler.md)
