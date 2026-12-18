# Web/UI/JuiControls/TJuiEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiEventParameter`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiEventParameter.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Encapsulates callback parameters for TJui* component events. Provides helper methods to retrieve PRADO controls from client-side IDs returned by callbacks.

## Key Properties/Methods

- `getControl($id)` - Retrieves a PRADO control from its client-side ID: `_` becomes the configured UniqueID separator (`TControl::getIdSeparator()`), so it fails for a control ID that contains `_`
- `__get($name)` - A name ending in `Control` returns the control of the callback parameter member of that name (e.g., `$param->DraggableControl` for `draggable`); any other name is read as a component property (e.g., `CallbackParameter`)
- `getCallbackParameter()` - Gets the callback parameter from jQuery UI

## See Also

- [TJuiDroppable](TJuiDroppable.md)
- [TJuiDraggable](TJuiDraggable.md)

## Change Log

- 4.3.3 — `__get()` reads a component property such as `CallbackParameter` by name; every name without the `Control` suffix returned null (#1668).
- 4.3.3 — `getControl()` joins IDs with the configured UniqueID separator (#1623).
