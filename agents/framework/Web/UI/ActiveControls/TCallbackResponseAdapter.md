# Web/UI/ActiveControls/TCallbackResponseAdapter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackResponseAdapter`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackResponseAdapter.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Alters `THttpResponse` for callback output. Uses [TCallbackResponseWriter](./TCallbackResponseWriter.md) instances instead of plain writers, allowing multiple content chunks with boundary delimiters. Supports delayed redirects and response data.

## Key Properties/Methods

- `createNewHtmlWriter($type, $response)` - Creates a new [TCallbackResponseWriter](./TCallbackResponseWriter.md), keeps it in the writer list, and returns the parent's `THtmlWriter` of class `$type` wrapped around it
- `flushContent($continueBuffering = true)` - Echoes each writer's `flush()` (boundary-wrapped chunk), then calls the parent
- `getResponseData()` / `setResponseData($data)` - Callback response data
- `httpRedirect($url)` - Does not redirect; a leading-`/` URL is prefixed with the request's base URL, `&amp;` is converted to `&`, and the result is stored so the page adapter can send it after page processing
- `getRedirectedUrl()` - Returns the stored redirect URL (null if none)

Declaration: `class TCallbackResponseAdapter extends THttpResponseAdapter`, since 3.1.

## See Also

- [TCallbackResponseWriter](./TCallbackResponseWriter.md), [TActivePageAdapter](./TActivePageAdapter.md), `THttpResponse`
