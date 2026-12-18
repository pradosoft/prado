# Web/UI/ActiveControls/TCallbackOptions

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackOptions`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackOptions.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Allows a common set of callback client-side options to be attached to active controls. Provides centralized configuration of [TCallbackClientSide](./TCallbackClientSide.md) options that can be shared across multiple controls via the `CallbackOptions` property.

## Key Properties/Methods

- `getClientSide()` - Returns the [TCallbackClientSide](./TCallbackClientSide.md) instance, created lazily by the protected `createClientSide()`; set options in a template with `<com:TCallbackOptions ClientSide.OnSuccess="..." />`

Declaration: `class TCallbackOptions extends TControl` (it is a control, not a component), since 3.1. A control references it by ID through `ActiveControl.CallbackOptions` (`TBaseActiveCallbackControl::setCallbackOptions()`); the options are cloned and the control's own `ClientSide` sub-properties take precedence. An ID that is not a `TCallbackOptions` throws `TConfigurationException` (`callback_invalid_callback_options`).

## See Also

- [TCallbackClientSide](./TCallbackClientSide.md), [TBaseActiveCallbackControl](./TBaseActiveCallbackControl.md)
