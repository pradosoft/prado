# Web/UI/WebControls/TRangeValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TRangeValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TRangeValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TRangeValidator tests whether an input value is within a specified range. It uses MinValue, MaxValue, and DataType properties to validate Integer, Float, Date, String, or StringLength values.

## Key Properties/Methods

- `getMinValue()` / `setMinValue($value)` - Minimum of the range (string, default `''`; an empty bound is not checked)
- `getMaxValue()` / `setMaxValue($value)` - Maximum of the range (string, default `''`; an empty bound is not checked)
- `getDataType()` / `setDataType($value)` - A `TRangeValidationDataType` value (`Integer`, `Float`, `Date`, `String`, `StringLength`); defaults to `String`. Any value other than the listed ones falls back to the `String` comparison
- `getStrictComparison()` / `setStrictComparison($value)` - Boolean, default `false`. When `true`, the bounds are exclusive (`>` and `<`); otherwise inclusive (`>=` and `<=`)
- `getDateFormat()` / `setDateFormat($value)` - Format for `Date` data, parsed with `TSimpleDateFormatter`; when empty, `strtotime()` (GNU date syntax) is used
- `getCharset()` / `setCharset($value)` - Charset for `StringLength` (`iconv_strlen`); when empty, the globalization charset is used, falling back to `UTF-8`

Empty input is always valid. `String` compares with `strcmp()`. The client class is `Prado.WebUI.TRangeValidator`; the client options carry `MinValue`, `MaxValue`, `DataType`, `StrictComparison`, and `DateFormat` (only when set).

## See Also

- [TBaseValidator](./TBaseValidator.md)
- [TRangeValidationDataType](./TRangeValidationDataType.md)
- [TValidationDataType](./TValidationDataType.md)
