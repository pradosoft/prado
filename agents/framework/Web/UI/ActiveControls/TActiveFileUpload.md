# Web/UI/ActiveControls/TActiveFileUpload

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveFileUpload`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveFileUpload.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Async file upload using hidden iframe. Does postback in hidden iframe followed by callback to raise OnFileUpload event. Displays status icons (spinning, checkmark, error) during upload. Supports HTML5 multiple file uploads. Requires application cache or security manager.

## Key Properties/Methods

- `getTempPath()` / `setTempPath($value)` - Temporary file storage path
- `getAutoPostBack()` / `setAutoPostBack($value)` - Auto callback on file selection
- `getCallbackJavascript()` - JavaScript to trigger callback manually
- `onFileUpload($param)` - Event raised when file upload completes
- `getFiles()` - Gets uploaded file items
- `getBusyImage()`, `getSuccessImage()`, `getErrorImage()` - Status indicator images
- `getClientClassName()` - Returns `Prado.WebUI.TActiveFileUpload`

### Callback token
The files of an upload travel from the iframe to the callback as a token (`pushParamsAndGetToken()` / `popParamsByToken()`, protected):
- With an application cache, the cache holds the serialized [TActiveFileUploadCallbackParams](./TActiveFileUploadCallbackParams.md) for 5 minutes under a token built with `random_bytes()`; the token is removed when used, so it works once and the client cannot forge the parameters.
- Without a cache, the token is the parameters encrypted by the security manager; a client forges it only with the application key. Without a cache or a security manager the control throws.
- A missing, expired, forged, truncated, or non-string token throws [TInvalidCallbackException](./TInvalidCallbackException.md) (`activefileupload_callbacktoken_invalid`). The parameters are unserialized with `allowed_classes` restricted to `TActiveFileUploadCallbackParams`.
- `raiseCallbackEvent()` loads the files into `$_FILES` under the control's unique ID.
- The `clientID` and `targetID` GET values echoed into the upload script are JavaScript-quoted.

## See Also

- `TFileUpload`, [ICallbackEventHandler](./ICallbackEventHandler.md), [TActiveFileUploadItem](./TActiveFileUploadItem.md)

## Change Log

- 4.3.3 — `raiseCallbackEvent()` loads the files under the unique ID of the control; a boolean comparison result was used as the `$_FILES` key (#1662).
- 4.3.3 — The callback token is validated with an exception, not `assert()`, and is created with `random_bytes()`, not `rand()` (#1662).
- 4.3.3 — The callback token `unserialize()` accepts only `TActiveFileUploadCallbackParams`, and the request IDs echoed into the upload script are quoted.
