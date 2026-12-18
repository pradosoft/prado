# Web/UI/WebControls/TAccordionViewCollection

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TAccordionViewCollection`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TAccordionViewCollection.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TAccordionViewCollection is a collection of TAccordionView controls for use within a TAccordion. Only TAccordionView objects can be added to this collection.

## Key Properties/Methods

- `insertAt()` - Inserts a TAccordionView at specified position; any other item throws `TInvalidDataTypeException` (`accordionviewcollection_accordionview_required`)
- `findIndexByID()` - Finds view index by its ID

## Change Log

- 4.3.3 — The invalid-item exception uses its own `accordionviewcollection_accordionview_required` message instead of the tab collection's.

## See Also

- [TAccordion](./TAccordion.md)
- [TAccordionView](./TAccordionView.md)
