# Web/UI/TEmptyControlCollection

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TEmptyControlCollection`**

## Class Info
**Location:** `framework/Web/UI/TEmptyControlCollection.php`
**Namespace:** `Prado\Web\UI`

## Overview
TEmptyControlCollection implements a control list that prohibits adding controls. It extends [TControlCollection](./TControlCollection.md) and is useful for controls that do not allow child controls. String items are silently ignored (used for property tags), but any other item type throws an exception (read-only collection).

## Key Properties/Methods

- `__construct(TControl $owner)` - Creates a read-only collection (`parent::__construct($owner, true)`)
- `insertAt($index, $item)` - Silently ignores string items; any other item is passed to the parent, which throws because the collection is read-only

Declaration: `class TEmptyControlCollection extends TControlCollection`, since 3.0.

## See Also

- [TControlCollection](./TControlCollection.md)
- [TControl](./TControl.md)
