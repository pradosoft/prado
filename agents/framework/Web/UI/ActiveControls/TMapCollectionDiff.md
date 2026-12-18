# Web/UI/ActiveControls/TMapCollectionDiff

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TMapCollectionDiff`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TMapCollectionDiff.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Calculates changes to attribute collections by comparing old and new TMap collections. Returns the added and changed items as name-value pairs, and each removed key with a null value. Items compare as strings; an array item (such as a jQuery UI option) compares by its elements and type. A null new map against an old map reports every old key as removed.

## Key Properties/Methods

- `getDifference()` - Returns array of changed attributes (removed ones null), or the null value if there is no difference

## See Also

- [TViewStateDiff](./TViewStateDiff.md), [TCallbackPageStateTracker](./TCallbackPageStateTracker.md)

## Change Log

- 4.3.3 — Array items compare by their elements, and a removed key is reported with a null value (#1668, #1666).
