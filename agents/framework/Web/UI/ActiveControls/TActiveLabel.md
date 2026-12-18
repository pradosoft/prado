# Web/UI/ActiveControls/TActiveLabel

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveLabel`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveLabel.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TLabel. Text and ForControl properties can be updated during callback and the changes are reflected on the client side.

## Key Properties/Methods

- `setText($value)` - Sets text with client-side update
- `setForControl($value)` - Sets associated control ID with client-side update. The label renders a `<label>` with an associated control and a `<span>` without one, so a change between an empty and a non-empty ID replaces the client element, and a change between two IDs sets `for`. Throws `TInvalidDataValueException` (`label_associatedcontrol_invalid`) in a callback for an ID that locates no control
- `getActiveControl()` - Returns [TBaseActiveControl](./TBaseActiveControl.md) options

## See Also

- `TLabel`, [IActiveControl](./IActiveControl.md)

## Change Log

- 4.3.3 — `setForControl()` removes `for` or replaces the element (span or label) when ForControl is cleared or set, and throws for an unknown control (#1661, #1666); a cleared or unknown ID raised a PHP error.
