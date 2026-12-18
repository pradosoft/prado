# Web/UI/ActiveControls/TViewStateDiff

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TViewStateDiff`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TViewStateDiff.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Abstract base class for calculating viewstate changes during callback requests. Tracks the difference between old and new viewstate values to optimize client-side updates by only sending changed properties.

## Key Properties/Methods

- `__construct($new, $old, $null)` - Stores the updated value, the value at the start of the request, and the null-object marker
- `$_new`, `$_old`, `$_null` (protected) - Updated viewstate value, viewstate value at request start, null object returned for "no difference"
- `getDifference()` - Abstract; returns the changes, or the null object if there is no difference

Declaration: `abstract class TViewStateDiff` (no parent), since 3.1.

## See Also

- [TScalarDiff](./TScalarDiff.md), [TStyleDiff](./TStyleDiff.md), [TMapCollectionDiff](./TMapCollectionDiff.md)
