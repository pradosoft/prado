# Web/UI/JuiControls/TJuiDatePicker

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiDatePicker`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiDatePicker.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Textbox with jQuery UI datepicker popup. Extends [TActiveTextBox](../ActiveControls/TActiveTextBox.md) to provide culture-aware date selection with callback support. When the textbox receives focus, a calendar popup allows users to select a date.

## Key Properties/Methods

- `getDateFormat()` / `setDateFormat($value)` - Date format string (default: dd-MM-yyyy)
- `getCulture()` / `setCulture($value)` - Culture/language setting
- `getDate()` / `setDate($value)` - Date string
- `getTimeStamp()` / `setTimeStamp($value)` - Unix timestamp
- `getData()` / `setData($value)` - IDataRenderer implementation
- `getValidationPropertyValue()` - The integer timestamp when valid (0 included), otherwise the original text
- `getTextMode()` - Fixed to single line; `setTextMode()` throws `TNotSupportedException`

The first date picker of a page registers the regional defaults of its culture (the `datepicker-<culture>.js` file for a culture other than `en`, and a ready script calling `jQuery.datepicker.setDefaults()`), under the end script key `TJuiDatePicker.regional`; `getValidEvents()` is empty.

## See Also

- [TJuiAutoComplete](TJuiAutoComplete.md)

## Change Log

- 4.3.3 — `getValidationPropertyValue()` returns the timestamp 0; 0 was treated as an unparsable text (#1677).
- 4.3.3 — The first date picker of each page registers the regional defaults; a static flag registered them once per PHP process, so later pages of a long-running worker got none (#1678).
