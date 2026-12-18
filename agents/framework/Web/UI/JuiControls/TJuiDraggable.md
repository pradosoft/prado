# Web/UI/JuiControls/TJuiDraggable

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiDraggable`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiDraggable.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Draggable panel based on jQuery UI Draggable interaction. Extends [TActivePanel](../ActiveControls/TActivePanel.md). Can be moved using the mouse and dropped over a [TJuiDroppable](TJuiDroppable.md).

`class TJuiDraggable extends TActivePanel implements IJuiOptions, ICallbackEventHandler`, since 3.3. The constructor sets a [TJuiControlAdapter](TJuiControlAdapter.md); options are a [TJuiControlOptions](TJuiControlOptions.md) object kept in view state (`Options.<Name>="..."` in templates). `getWidget()` returns `'draggable'`, `getWidgetID()` the client ID; `addAttributesToRender()` emits the `id` and registers an end script `jQuery('#<ID>').draggable(<options>)`. `raiseCallbackEvent($param)` delegates to the options object, which raises the matching `on*` event.

## Key Properties/Methods

- `getOptions()` - Draggable options (axis, containment, cursor, helper, etc.)
- `getValidOptions()` - Valid options: addClasses, appendTo, axis, cancel, connectToSortable, containment, cursor, cursorAt, delay, disabled, distance, grid, handle, helper, iframeFix, opacity, refreshPositions, revert, revertDuration, scope, scroll, scrollSensitivity, scrollSpeed, snap, snapMode, snapTolerance, stack, zIndex
- `getValidEvents()` - Events: create, drag, start, stop
- `onCreate($params)` - Raises OnCreate event
- `onDrag($params)` - Raises OnDrag event
- `onStart($params)` - Raises OnStart event
- `onStop($params)` - Raises OnStop event

## See Also

- [TJuiDroppable](TJuiDroppable.md)
- [TJuiEventParameter](TJuiEventParameter.md)
