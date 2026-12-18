# Data/ActiveRecord/Scaffold/InputBuilder/TScaffoldInputCommon

### Directories
[framework](../../../../INDEX.md) / [Data](../../../INDEX.md) / [ActiveRecord](../../INDEX.md) / [Scaffold](../INDEX.md) / [InputBuilder](./INDEX.md) / **`TScaffoldInputCommon`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Scaffold/InputBuilder/TScaffoldInputCommon.php`
**Namespace:** `Prado\Data\ActiveRecord\Scaffold\InputBuilder`

## Overview
`Prado\Data\ActiveRecord\Scaffold\InputBuilder\TScaffoldInputCommon`

Common scaffold input builder methods for all database drivers.

Inherits from [`TScaffoldInputBase`](./TScaffoldInputBase.md).

## Description

`TScaffoldInputCommon` provides common methods for creating scaffold input controls that work across all database drivers. It extends `TScaffoldInputBase` with implementations for standard data types.

## Control Creation Methods

### `createBooleanControl($container, $column, $record)`

Creates a `TCheckBox` for boolean columns.

### `createDefaultControl($container, $column, $record)`

Creates a `TTextBox` for standard columns.

### `createMultiLineControl($container, $column, $record)`

Creates a multiline `TTextBox` for text/blob columns.

### `createIntegerControl($container, $column, $record)`

Creates a `TTextBox` with `TDataTypeValidator` for integers.

### `createFloatControl($container, $column, $record)`

Creates a `TTextBox` with validation for decimal numbers.

### `createDateControl($container, $column, $record)`

Creates a `TDatePicker` for date columns.

### `createTimeControl($container, $column, $record)`

Creates three `TDropDownList` controls (hours, minutes, seconds) for time columns.

### `createDateTimeControl($container, $column, $record)`

Creates a `TDatePicker` plus time dropdowns for datetime columns.

### `createSetControl($container, $column, $record)`

Creates a `TCheckBoxList` for SET-type columns.

### `createEnumControl($container, $column, $record)`

Creates a `TRadioButtonList` for ENUM-type columns.

### `createYearControl($container, $column, $record)`

Creates a `TDropDownList` with years (current-10 to current+10), widened to include a numeric stored value outside that range.

## Validator Methods

### `createRequiredValidator($container, $column, $record)`

Creates a `TRequiredFieldValidator` for non-null columns.

### `createTypeValidator($container, $column, $record)`

Creates a `TDataTypeValidator` for type checking.

### `createRangeValidator($container, $column, $record)`

Creates a `TRangeValidator` for numeric range checking.

## Value Retrieval Methods

### `getDefaultControlValue($container, $column, $record)`

Gets the value of the default input: a `TCheckBox` returns its checked state; a `TTextBox` returns its text, or `null` when the text is blank, the column allows null and its PHP type is not `string` (`getIsNullForBlankText()`, protected, @since 4.3.3), so a blank nullable numeric or boolean column stores `NULL` while a nullable string column keeps `''`; with no default input it returns `''`.

### `getDateTimeValue($container, $column, $record)`

Combines date and time controls into a datetime string.

### `getTimeValue($container, $column, $record)`

Combines hour, minute, second dropdowns into a zero-padded `HH:MM:SS` string (`getDateTimeValue()` prefixes the date).

### `getSetValue($container, $column, $record)`

Gets comma-separated selected values from CheckBoxList.

### `getEnumValue($container, $column, $record)`

Gets the text of the selected item of the RadioButtonList, or `null` when nothing is selected.

## See Also

- [TScaffoldInputBase](./TScaffoldInputBase.md)
- `Prado\Web\UI\WebControls\TCheckBox`
- `Prado\Web\UI\WebControls\TTextBox`
- `Prado\Web\UI\WebControls\TDatePicker`
- `Prado\Web\UI\WebControls\TDropDownList`

## Category

ActiveRecord Scaffold InputBuilder

## Change Log
- 4.3.3 — Blank text for a nullable non-string column is stored as `NULL`.
- 4.3.3 — Time values are zero padded; `getEnumValue()` returns `null` with no selection; the year list includes the stored year.
- 4.3.3 — The date picker uses `setDateInputMode()` (the removed `setInputMode()` call failed); validator messages are spelled correctly; null set values no longer raise a deprecation.
