# Web/UI/ActiveControls/TActiveRadioButton

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveRadioButton`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveRadioButton.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TRadioButton with AutoPostBack enabled by default. Text and Checked properties can be updated during callback. GroupName cannot be changed during callback as the client-side name attribute is read-only.

## Key Properties/Methods

- `setText($value)` - Sets text with client-side update
- `setChecked($value)` - Sets checked state with client-side update
- `raiseCallbackEvent($param)` - Raises callback event
- `onCallback($param)` - Event raised when callback is requested
- `getDefaultLabelID()` (protected) - The `id` of the `LabelAttributes`, or the client ID with `_label` when they have none
- `getClientClassName()` - Returns `Prado.WebUI.TActiveRadioButton`

## See Also

- `TRadioButton`, [ICallbackEventHandler](./ICallbackEventHandler.md), [TActiveRadioButtonList](./TActiveRadioButtonList.md)

## Change Log

- 4.3.3 — A default label ID is kept in `LabelAttributes`; the radio button recursed without end (#1661).
