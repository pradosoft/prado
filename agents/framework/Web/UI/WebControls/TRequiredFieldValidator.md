# Web/UI/WebControls/TRequiredFieldValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TRequiredFieldValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TRequiredFieldValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TRequiredFieldValidator makes the associated input control a required field. Validation fails if the value does not change from the InitialValue upon losing focus. Also works with TListControl and TRadioButton groups.

## Key Properties/Methods

- `getInitialValue()` / `setInitialValue($value)` - Initial value that validation checks against
- `evaluateIsValid()` - Returns true if input changed from initial value; for a list control, true when a selected item's value is not exactly the initial value

## See Also

- [TBaseValidator](./TBaseValidator.md)

## Change Log

- 4.3.3 — List selections are compared to `InitialValue` strictly, so `01` differs from `1`.
