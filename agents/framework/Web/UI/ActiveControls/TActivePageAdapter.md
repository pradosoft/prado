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
- `registerControlToRender($control, $writer)` - Registers control for deferred rendering and returns the writer it renders into; a control registers once, so a later call returns the first writer ([TCallbackClientScript](./TCallbackClientScript.md) sends that writer's boundary)
- `renderDeferredControl($control, $writer)` - Renders a registered control with `render()`; its `onRenderFilter` handlers, then those of ancestors with `RenderFilterFragments` (`getDeferredFilters()`, raised by `filterFragment()` with `getIsFragment()` true, inside `getFragmentContext()`), filter what it writes into a `TCallbackResponseWriter`, which keeps its boundary. Each capture starts `getControlDepth()` levels below its filtering control, and `filterFragment()` encloses the fragment in the markers of the levels above it, so `TControl.RenderFilterDepth` counts as in a full render. `getFragmentStartTag()` reads the `data-prado-filter-exempt` attribute through `getFragmentExemptValue()`, from a web control's dataset or from the attributes. (@since 4.4.0)
- `getCallbackEventTarget()` - Gets the callback event target control
- `setCallbackEventTarget($control)` - Sets the callback event target
- `getSendsPageState()` - Whether the response sends `X-PRADO-PAGESTATE`: a callback control target follows its `ClientSide.EnablePageStateUpdate`, any other target always sends it, and no target sends none (4.4.0)
- `getCallbackClientHandler()` - Returns [TCallbackClientScript](./TCallbackClientScript.md) handler
- `CALLBACK_DATA_HEADER`, `CALLBACK_ACTION_HEADER`, etc. - Response header constants
- `CALLBACK_SCRIPTLIST_HEADER`, `CALLBACK_STYLESHEETLIST_HEADER` - JSON lists from `TClientScriptManager::getCallbackScriptList()` and `getCallbackStyleSheetList()`: an entry is a URL, or an object with `url` and the attributes of the tag (`integrity`, `async`, `defer`, `media`, `timestamp`); `ajax3.js` loads the scripts in order and skips a script that differs from a loaded one only in its timestamp; the lists are encoded with `JSON_HEX_TAG`, so a value cannot hold the boundary of a response part (4.4.0)
- `CALLBACK_CSRFTOKEN_HEADER` (`X-PRADO-CSRF-TOKEN`) - A fresh `THttpRequest::getCsrfToken()` sent by `renderResponse()` while `TPage.EnableCsrfValidation` is on; `ajax3.js` `updateCsrfToken()` writes it into the `PRADO_CSRF_TOKEN` field (@since 4.4.0)
- `CALLBACK_VIEWTRANSITION_HEADER` (`X-PRADO-VIEWTRANSITION`) - `1`, sent by `renderResponse()` for a response with client actions when `getIsViewTransition()` is true (`TPage.CallbackViewTransition` or `TCallbackClientScript::getViewTransition()`); `ajax3.js` then runs the actions inside a view transition. See [CallbackViewTransition](./CallbackViewTransition.md) (@since 4.4.0)

## See Also

- `TControlAdapter`, [ICallbackEventHandler](./ICallbackEventHandler.md), [TCallbackResponseAdapter](./TCallbackResponseAdapter.md)
