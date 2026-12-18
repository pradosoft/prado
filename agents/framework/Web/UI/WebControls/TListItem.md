# Web/UI/WebControls/TListItem

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TListItem`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TListItem.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TListItem represents an item in a list control. Each item has Text and Value properties, can be selected or enabled, and can have custom attributes rendered.

## Key Properties/Methods

- `getText()` / `setText()` - Gets or sets the item text
- `getValue()` / `setValue()` - Gets or sets the item value
- `getSelected()` / `setSelected()` - Gets or sets whether item is selected
- `getEnabled()` / `setEnabled()` - Gets or sets whether item is enabled
- `getAttributes()` - Returns TAttributeCollection for custom attributes; `__clone()` clones it (@since 4.3.3)
- `getHasAttributes()` - Returns whether item has custom attributes
- `hasAttribute()` - Checks if named attribute exists
- `getAttribute()` / `setAttribute()` - Gets or sets attribute value
- `removeAttribute()` - Removes an attribute

## See Also

- [TListControl](./TListControl.md)

## Change Log

- 4.3.3 — `__clone()` clones the attributes so a cloned item changes independently.
