# Web/UI/WebControls/TCompareValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TCompareValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TCompareValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TCompareValidator extends `TBaseValidator` (since 3.0). It compares the value of the validated control with another control's value or a constant. An empty validated value is valid; an empty `ControlToCompare` value is invalid. A missing `ControlToCompare` control throws `TInvalidDataValueException` (`comparevalidator_controltocompare_invalid`). The client class is `Prado.WebUI.TCompareValidator`.

## Properties

All are viewstate-backed.

- `ControlToCompare` (string, default `''`) - ID path of the control to compare against; takes precedence over `ValueToCompare`.
- `ValueToCompare` (string, default `''`) - Constant to compare against.
- `DataType` ([`TValidationDataType`](./TValidationDataType.md), default `String`) - Values are cast for `Integer` and `Float`, parsed for `Date`, and used as-is for `String`.
- `Operator` ([`TValidationCompareOperator`](./TValidationCompareOperator.md), default `Equal`) - `Equal`, `NotEqual`, `GreaterThan`, `GreaterThanEqual`, `LessThan` or `LessThanEqual`.
- `DateFormat` (string, default `''`) - With `Date` data, parsed with `TSimpleDateFormatter`; when empty, `strtotime()` is used.

## Methods

- `evaluateIsValid()` - Performs the comparison on the typed values.

## See Also

- [TBaseValidator](./TBaseValidator.md)
