# Web/UI/ActiveControls/TInvalidCallbackException

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TInvalidCallbackException`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TInvalidCallbackException.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
`class TInvalidCallbackException extends TException`, since 3.1, with no members of its own. Thrown when a callback request is invalid: by [TActivePageAdapter](./TActivePageAdapter.md) when the callback target control is not found (`callback_invalid_target`) or does not implement [ICallbackEventHandler](./ICallbackEventHandler.md) (`callback_invalid_handler`), and by `TActiveFileUpload` when the upload callback token is invalid or expired (`activefileupload_callbacktoken_invalid`).

## See Also

- [TCallbackErrorHandler](./TCallbackErrorHandler.md), [TActivePageAdapter](./TActivePageAdapter.md)
