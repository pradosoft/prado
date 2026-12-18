# Web/UI/ActiveControls/TActiveMultiView

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveMultiView`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveMultiView.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TMultiView. Re-renders on callback when ActiveView or ActiveViewIndex is changed. Uses a span container element for the MultiView content.

## Key Properties/Methods

- `__construct()` - Sets a `TActiveControlAdapter` as the adapter
- `getActiveControl()` - Returns the [TBaseActiveControl](./TBaseActiveControl.md) options
- `setActiveViewIndex($value)` / `setActiveView($value)` - Call the parent and, when the client side can be updated, register the control with the page adapter for re-rendering
- `getContainerID()` (protected) - Returns `<ClientID>_Container`
- `render($writer)` - Deferred to the page adapter until pre-render has passed; afterwards renders the container and replaces its content via `getCallbackClient()->replaceContent()` when the client side can be updated
- `renderMultiView($writer)` (protected) - Renders the MultiView wrapped in a `span` carrying the container ID

Declaration: `class TActiveMultiView extends TMultiView implements IActiveControl`, since 3.1.6.

## See Also

- `TMultiView`, [IActiveControl](./IActiveControl.md)
