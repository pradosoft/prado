# Web/UI/ActiveControls/TActiveCheckBox

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveCheckBox`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveCheckBox.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TCheckBox with AutoPostBack enabled by default. Text and Checked properties can be updated during callback and reflected on the client side.

## Key Properties/Methods

- `setText($value)` - Sets text with client-side update
- `setChecked($value)` - Sets checked state with client-side update
- `raiseCallbackEvent($param)` - Raises callback event
- `onCallback($param)` - Event raised when callback is requested
- `getDefaultLabelID()` (protected) - The `id` of the `LabelAttributes`, or the client ID with `_label` when they have none
- `getClientClassName()` - Returns `Prado.WebUI.TActiveCheckBox`

## See Also

- `TCheckBox`, [ICallbackEventHandler](./ICallbackEventHandler.md), [TActiveCheckBoxList](./TActiveCheckBoxList.md)

## Change Log

- 4.3.3 — A default label ID is kept in `LabelAttributes`; the check box label lost its ID (#1661).
