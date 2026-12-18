# Xml/TXmlElementList

### Directories
[framework](../INDEX.md) / [Xml](./INDEX.md) / **`TXmlElementList`**

## Class Info
**Location:** `framework/Xml/TXmlElementList.php`
**Namespace:** `Prado\Xml`
**Extends:** [`TList`](../Collections/TList.md)
**Since:** 3.0

## Overview
`TXmlElementList` represents a collection of [`TXmlElement`](./TXmlElement.md) objects. It extends [`TList`](../Collections/TList.md) and adds proper parent/child relationship handling for XML elements.

## Key Features
- Extends [TList](../Collections/TList.md) for collection operations
- Manages parent/child relationships for XML elements
- Handles addition and removal of elements with proper relationship management
- Maintains proper parent references when adding/removing elements

## Constructor
```php
public function __construct(?TXmlElement $owner)
```
- Initializes a new `TXmlElementList` with the specified owner element

## Methods

### Collection Management
- `insertAt($index, $item)` - Inserts item at specified position with parent relationship handling. A non-`TXmlElement` item throws `TInvalidDataTypeException` (`xmlelementlist_xmlelement_required`). An element that already has a parent is moved: it is inserted first and then removed from its previous list (the old index is adjusted when it is in this same list). Inserting the owner or one of its ancestors throws `TInvalidOperationException` (`xmlelementlist_circular_insert`, checked by `isOwnerOrAncestor()`, @since 4.3.3), because it would make a cycle.
- `removeAt($index)` - Removes item at specified position with cleanup

### Properties
- `getOwner()` - Gets the owner of this list (protected)

## Parent/Child Relationship Management
- When inserting elements, it properly sets the parent reference
- When removing elements, it clears the parent reference
- Handles moving elements between different parent lists properly

## Change Log

- 4.3.3 — Inserting an element into itself or one of its descendants throws instead of creating a cycle.
