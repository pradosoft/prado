# Web/UI/WebControls/TViewCollection

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TViewCollection`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TViewCollection.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TViewCollection represents a collection that maintains TView controls. It extends TControlCollection and ensures only TView instances can be added to the collection.

## Key Properties/Methods

- `insertAt($index, $item)` - Inserts a TView at specified position; throws `TInvalidDataTypeException` (`viewcollection_view_required`) for any other item type

## See Also

- [TMultiView](./TMultiView.md)
- [TView](./TView.md)
