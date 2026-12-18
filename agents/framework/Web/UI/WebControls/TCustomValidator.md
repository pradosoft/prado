# Web/UI/WebControls/TCustomValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TCustomValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TCustomValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TCustomValidator extends `TBaseValidator` (since 3.0). It validates through a user handler of `OnServerValidate` and optionally a client-side JavaScript function. The client class is `Prado.WebUI.TCustomValidator`.

## Properties

- `ClientValidationFunction` (string, default `''`) - Name of the client-side validation function. The client validator is registered only when it is set.

## Events

- `onServerValidate($value)` - Raises `OnServerValidate` with a `TServerValidateEventParameter` (initially valid). It returns the parameter's `IsValid` result.

## Methods

- `evaluateIsValid()` - Passes the validated control's value (`''` when no `ControlToValidate` is set) to `onServerValidate()`.
- `getValidationTarget()` - Returns the control to validate, or `null` when none is set. It throws `TInvalidDataTypeException` (`basevalidator_validatable_required`) when the control is not found.

## See Also

- [TBaseValidator](./TBaseValidator.md)
