# Web/UI/ActiveControls/TActiveDatePickerClientScript

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveDatePickerClientScript`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveDatePickerClientScript.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Client-side options for [TActiveDatePicker](./TActiveDatePicker.md). Extends [TCallbackClientSide](./TCallbackClientSide.md) with `OnDateChanged` event handler that fires when the date picker's date changes, receiving the formatted date as parameter.

`class TActiveDatePickerClientScript extends TCallbackClientSide`, since 3.2.1. The date is formatted per `TDatePicker::DateFormat`. The setter stores the code through `setFunction('OnDateChanged', ...)`.

## Key Properties/Methods

- `setOnDateChanged($javascript)` / `getOnDateChanged()` - JavaScript to execute when date changes

## See Also

- [TCallbackClientSide](./TCallbackClientSide.md), [TActiveDatePicker](./TActiveDatePicker.md)
