# Web/UI/WebControls/TTabViewCollection

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTabViewCollection`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTabViewCollection.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTabViewCollection maintains a list of TTabView controls belonging to a TTabPanel. It extends TControlCollection and ensures only TTabView instances can be added to the collection.

## Key Properties/Methods

- `insertAt($index, $item)` - Inserts a TTabView at specified position; throws `TInvalidDataTypeException` (`tabviewcollection_tabview_required`) for any other item type
- `findIndexByID($id)` - Returns the index of the tab view whose explicit ID (`getID(false)`) matches, or `-1` if not found

## See Also

- [TTabPanel](./TTabPanel.md)
- [TTabView](./TTabView.md)
