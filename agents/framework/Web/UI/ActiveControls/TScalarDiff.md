# Web/UI/ActiveControls/TScalarDiff

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TScalarDiff`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TScalarDiff.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Calculates changes to scalar values by comparing old and new values. Returns the new value if different from old, or a null object if unchanged.

## Key Properties/Methods

- `getDifference()` - Returns the null object (`$_null`) when the new and old values have the same type and are identical (`===`), otherwise the new value

Declaration: `class TScalarDiff extends TViewStateDiff`, since 3.1.

## See Also

- [TViewStateDiff](./TViewStateDiff.md), [TCallbackPageStateTracker](./TCallbackPageStateTracker.md)
