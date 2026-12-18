# Web/UI/ActiveControls/TBaseActiveCallbackControl

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TBaseActiveCallbackControl`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TBaseActiveCallbackControl.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Common options and functionality for active controls that perform callback requests. Extends [TBaseActiveControl](./TBaseActiveControl.md) with client-side options, validation support, and callback parameter handling.

## Key Properties/Methods

- `getClientSide()` - Returns [TCallbackClientSide](./TCallbackClientSide.md) options
- `getCausesValidation()` / `setCausesValidation($value)` - Trigger validation on callback
- `getValidationGroup()` / `setValidationGroup($value)` - Validator group
- `getCallbackParameter()` / `setCallbackParameter($value)` - Parameter sent with callback
- `getCallbackOptions()` / `setCallbackOptions($value)` - ID of [TCallbackOptions](./TCallbackOptions.md) to clone. `findCallbackOptions()` (protected, @since 4.3.3) looks the ID up in the control's naming container and then in each enclosing naming container (a naming-container control such as a list searches its own children first; `TCheckBoxList` uses its standard `findControl($id, true)`); a path such as `Page.Options` names an object. The `ClientSide` subproperties take precedence over the cloned options
- `registerCallbackClientScript($class, $options)` - Register callback JavaScript
- `getJavascript()` - Get JavaScript callback request instance
- `canCauseValidation()` - Check if validation can be triggered

## See Also

- [TBaseActiveControl](./TBaseActiveControl.md), [TCallbackClientSide](./TCallbackClientSide.md), [ICallbackEventHandler](./ICallbackEventHandler.md)

## Change Log

- 4.3.3 — `CallbackOptions` given as an ID is found in each enclosing naming container; only the own naming container was searched.
