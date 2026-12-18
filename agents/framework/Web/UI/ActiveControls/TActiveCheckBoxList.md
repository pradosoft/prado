# Web/UI/ActiveControls/TActiveCheckBoxList

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveCheckBoxList`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveCheckBoxList.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TCheckBoxList with AutoPostBack enabled. When a checkbox is clicked, raises OnSelectedIndexChanged followed by OnCallback. Selection changes are updated on the client side when EnableUpdate is true.

## Key Properties/Methods

- `createRepeatedControl()` - Creates [TActiveCheckBoxListItem](./TActiveCheckBoxListItem.md) for each item
- `raiseCallbackEvent($param)` - Raises callback event
- `onCallback($param)` - Event raised when callback is requested
- `getSpanNeeded()` - Returns true when the list is rendered inside a span: Raw layout, or no items. A callback update replaces the element with the list's id, so an empty list renders a span with the id while a list with items renders its container with the id.
- `getClientClassName()` - Returns `Prado.WebUI.TActiveCheckBoxList`

## See Also

- `TCheckBoxList`, [TActiveCheckBoxListItem](./TActiveCheckBoxListItem.md), [ICallbackEventHandler](./ICallbackEventHandler.md)

## Change Log

- 4.3.3 — `getSpanNeeded()` is true only for the Raw layout or an empty list, and list attributes render on the container only, without a duplicate `id`.
