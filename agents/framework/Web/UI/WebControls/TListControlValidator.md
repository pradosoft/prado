# Web/UI/WebControls/TListControlValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TListControlValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TListControlValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TListControlValidator validates selection count and values in list controls that allow multiple selection (TListBox, TCheckBoxList, etc.).

## Key Properties/Methods

- `MinSelection` - Minimum required selections
- `MaxSelection` - Maximum allowed selections
- `RequiredSelections` - Comma-separated list of required values
- `evaluateIsValid()` - Validates selection count and required values
- `getValidationListControl()` - Protected; resolves `ControlToValidate` to a `TListControl` or throws `TConfigurationException`

## See Also

- [TBaseValidator](./TBaseValidator.md)
- [TListControl](./TListControl.md)

## Change Log

- 4.3.3 — `RequiredSelections` compares values strictly and honors the value `'0'`.
- 4.3.3 — A target that is not a `TListControl` throws `TConfigurationException` (`listcontrolvalidator_invalid_control`) from validation as well as from client script generation.
