# Web/UI/ActiveControls/TCallbackEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackEventParameter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackEventParameter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Provides parameter passed during callback requests. Contains the callback request parameter and allows setting response data to return to the client. Uses [TCallbackResponseWriter](./TCallbackResponseWriter.md) for rendering content.

## Key Properties/Methods

- `__construct($response, $parameter)` - Takes the `THttpResponse` and the callback request parameter
- `getCallbackParameter()` - The callback request parameter
- `getNewWriter()` - Returns a NEW `THtmlWriter` (backed by a [TCallbackResponseWriter](./TCallbackResponseWriter.md)) from `$response->createHtmlWriter(null)`; each writer gets its own boundary, so reuse one writer to put several controls' output into one replacement
- `getResponseData()` / `setResponseData($value)` - Data to return to the client; delegated to the response's [TCallbackResponseAdapter](./TCallbackResponseAdapter.md)

Declaration: `class TCallbackEventParameter extends \Prado\TEventParameter`, since 3.1. [TActivePageAdapter](./TActivePageAdapter.md) creates it and passes it to `ICallbackEventHandler::raiseCallbackEvent()`.

## See Also

- [ICallbackEventHandler](./ICallbackEventHandler.md), [TActivePageAdapter](./TActivePageAdapter.md)
