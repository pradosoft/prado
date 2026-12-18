# Web/UI/WebControls/TServerValidateEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TServerValidateEventParameter`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TServerValidateEventParameter.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TServerValidateEventParameter encapsulates event data for the OnServerValidate event of TCustomValidator. It contains the value to be validated and allows the server-side handler to set whether validation passed.

## Key Properties/Methods

- `__construct($value, $isValid)` - Sets the value and the initial validity (`TCustomValidator` passes `true`)
- `getValue()` - The value to be validated (read-only)
- `getIsValid()` - Whether the value is valid; default `true`
- `setIsValid(bool)` - Sets whether validation passed; the value is coerced to bool

## See Also

- [TCustomValidator](./TCustomValidator.md)
