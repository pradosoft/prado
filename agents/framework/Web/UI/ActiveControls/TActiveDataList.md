# Web/UI/ActiveControls/TActiveDataList

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDataList`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDataList.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Data-bound list control using callbacks instead of postbacks. Uses span container for client-side content replacement. Supports automatic pager rendering when data source changes.

## Key Properties/Methods

- `__construct()` - Sets a `TActiveControlAdapter` as the adapter
- `setDataSource($value)` - Sets the data source; when the control can update the client side it also registers every `TActivePager` whose `ControlToPaginate` is this control's ID (private `renderPager()`) and registers itself for rendering through the page adapter
- `getContainerID()` (protected) - Returns `<ClientID>_Container`, the ID of the surrounding span
- `render($writer)` - If pre-render has passed, renders the list inside the container span (private `renderDataList()`) and, when the client side can be updated, replaces the container content through `getCallbackClient()->replaceContent()`; otherwise registers itself with the page adapter for deferred rendering
- `getActiveControl()` - Returns the [TBaseActiveControl](./TBaseActiveControl.md) options

Declaration: `class TActiveDataList extends TDataList implements IActiveControl`. The class carries no `@since` tag.

## See Also

- `TDataList`, [TActivePager](./TActivePager.md), [IActiveControl](./IActiveControl.md)
