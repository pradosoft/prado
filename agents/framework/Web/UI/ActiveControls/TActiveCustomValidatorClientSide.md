# Web/UI/ActiveControls/TActiveCustomValidatorClientSide

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveCustomValidatorClientSide`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveCustomValidatorClientSide.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Client-side options (`class TActiveCustomValidatorClientSide extends TCallbackClientSide`, since 3.1) for [TActiveCustomValidator](./TActiveCustomValidator.md). Provides OnValidate, OnValidationSuccess, and OnValidationError events plus ObserveChanges option to revalidate when control value changes.

## Key Properties/Methods

- `setOnValidate($javascript)` / `getOnValidate()` - Before validation functions called
- `setOnValidationSuccess($javascript)` / `getOnValidationSuccess()` - After successful validation
- `setOnValidationError($javascript)` / `getOnValidationError()` - After validation failure
- `setObserveChanges($value)` / `getObserveChanges()` - Revalidate when the control to validate changes; boolean, defaults to `true` when the option is unset

The three script setters store the code through `setFunction()` (so it is wrapped as a JavaScript function); `OnValidationSuccess` and `OnValidationError` override the default client-side validator behavior.

## See Also

- [TCallbackClientSide](./TCallbackClientSide.md), [TActiveCustomValidator](./TActiveCustomValidator.md)
