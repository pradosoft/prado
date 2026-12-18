# Web/UI/ActiveControls/TActiveDropDownList

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDropDownList`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDropDownList.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TDropDownList with AutoPostBack enabled. Selection changes trigger callbacks. List items can be added dynamically during callback. Uses [TActiveListControlAdapter](./TActiveListControlAdapter.md).

## Key Properties/Methods

- `__construct()` - Sets a [TActiveListControlAdapter](./TActiveListControlAdapter.md) as the adapter and sets `AutoPostBack` to true
- `getActiveControl()` - Returns the `TBaseActiveCallbackControl` options; `getClientSide()` returns its [TCallbackClientSide](./TCallbackClientSide.md)
- `createListItemCollection()` (protected) - Creates a [TActiveListItemCollection](./TActiveListItemCollection.md) bound to this control
- `raiseCallbackEvent($param)` - `ICallbackEventHandler` implementation; calls `onCallback()`
- `onCallback($param)` - Raises `OnCallback` (after `OnSelectedIndexChanged`) with a `TCallbackEventParameter`
- `onPreRender($param)` - Calls the adapter's `updateListItems()` so list changes made after `OnLoad` reach the client
- `getClientClassName()` (protected) - Returns `Prado.WebUI.TActiveDropDownList`
- `renderClientControlScript($writer)` (protected) renders nothing; `addAttributesToRender($writer)` (protected) always renders the `id` attribute and, when `AutoPostBack` is true, registers the callback client script with the post-back options

Declaration: `class TActiveDropDownList extends TDropDownList implements IActiveControl, ICallbackEventHandler`, since 3.1.

## See Also

- `TDropDownList`, [TActiveListItemCollection](./TActiveListItemCollection.md), [ICallbackEventHandler](./ICallbackEventHandler.md)
