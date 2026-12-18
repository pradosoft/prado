# Web/UI/ActiveControls/TActivePageAdapter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActivePageAdapter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActivePageAdapter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Callback request handler for TPage. Intercepts callback requests, routes to `raiseCallbackEvent()`, and sends response via `X-PRADO-*` headers. Manages deferred control rendering, response data, page state updates, and delayed redirects.

## Key Properties/Methods

- `processCallbackEvent($writer)` - Processes the callback request
- `renderCallbackResponse($writer)` - Renders callback response with headers
- `registerControlToRender($control, $writer)` - Registers control for deferred rendering and returns the writer the control renders into; a control registers once, so a later call keeps (and returns) the first writer
- `getSendsPageState()` (protected, @since 4.3.3) - Whether the response sends the `X-PRADO-PAGESTATE` header: a target with [TBaseActiveCallbackControl](./TBaseActiveCallbackControl.md) client-side options sends it when `EnablePageStateUpdate` is true; any other target (a control with no callback client-side options, retargeted) always sends it; no target sends none
- `getCallbackEventTarget()` - Gets the callback event target control (an [ICallbackEventHandler](./ICallbackEventHandler.md), or null)
- `setCallbackEventTarget($control)` - Sets the callback event target; `getCallbackEventParameter()` / `setCallbackEventParameter()` hold the JSON-decoded parameter
- `getCallbackClientHandler()` - Returns [TCallbackClientScript](./TCallbackClientScript.md) handler
- `CALLBACK_DATA_HEADER`, `CALLBACK_ACTION_HEADER`, `CALLBACK_ERROR_HEADER`, `CALLBACK_DEBUG_HEADER`, `CALLBACK_PAGESTATE_HEADER`, `CALLBACK_SCRIPTLIST_HEADER`, `CALLBACK_STYLESHEETLIST_HEADER`, `CALLBACK_STYLESHEET_HEADER`, `CALLBACK_HIDDENFIELDLIST_HEADER`, `CALLBACK_REDIRECT` - Response header names (`X-PRADO-*`)

## See Also

- `TControlAdapter`, [ICallbackEventHandler](./ICallbackEventHandler.md), [TCallbackResponseAdapter](./TCallbackResponseAdapter.md)

## Change Log

- 4.3.3 — A callback retargeted to a control without callback client-side options sends the page state; `getClientSide()` was called on it.
- 4.3.3 — `registerControlToRender()` returns the registered writer.
