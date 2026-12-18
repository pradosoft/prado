# Web/UI/ActiveControls/TCallbackClientSide

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackClientSide`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackClientSide.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
`class TCallbackClientSide extends TClientSideOptions`, since 3.1. Stores client-side callback options and event handlers. Manages the callback lifecycle events (onPreDispatch, onUninitialized, onLoading, onLoaded, onInteractive, onComplete, onSuccess, onFailure, onException) and configuration options like PostState, RequestTimeOut, EnablePageStateUpdate, PostBackTarget, PostBackParameter and RetryLimit. Each handler setter stores its code with `setFunction()`, so the code is wrapped as `function(sender, parameter){ ... }`.

## Key Properties/Methods

- `setOnPreDispatch($javascript)` / `getOnPreDispatch()` - Before request dispatch
- `setOnUninitialized($javascript)` / `getOnUninitialized()` - Request uninitialized
- `setOnLoading($javascript)` / `getOnLoading()` - Request initiated
- `setOnLoaded($javascript)` / `getOnLoaded()` - Request begins
- `setOnInteractive($javascript)` / `getOnInteractive()` - Request in progress
- `setOnComplete($javascript)` / `getOnComplete()` - Response returned
- `setOnException($javascript)` / `getOnException()` - Request/response error
- `setOnSuccess($javascript)` / `getOnSuccess()` - Successful response
- `setOnFailure($javascript)` / `getOnFailure()` - Failed response
- `setPostState($value)` / `getPostState()` - Post form inputs with callback; stored in the `PostInputs` option (the setter ensures a boolean; the client default is true)
- `setRequestTimeOut($value)` / `getRequestTimeOut()` - Request timeout in ms (integer)
- `setRetryLimit($value)` / `getRetryLimit()` - Number of retries on timeout (integer; `@since 4.1`; the setter doc says the default is 1, meaning no retry)
- `setEnablePageStateUpdate($value)` / `getEnablePageStateUpdate()` - Whether the response updates the page state; the getter returns `true` when unset
- `setPostBackTarget($value)` / `getPostBackTarget()` - Event target ID (option `EventTarget`); a `TControl` is converted to its `UniqueID`
- `setPostBackParameter($value)` / `getPostBackParameter()` - Event parameter (option `EventParameter`)

Opera does not fire `onLoading` and `onLoaded` correctly; PRADO fires them right after `onPreDispatch` there. The `onUninitialized`, `onLoading`, `onLoaded` and `onInteractive` events are not consistent across browsers.

## See Also

- [TCallbackOptions](./TCallbackOptions.md), [TBaseActiveCallbackControl](./TBaseActiveCallbackControl.md)
