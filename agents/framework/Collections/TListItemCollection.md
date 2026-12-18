# Collections/TListItemCollection

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TListItemCollection`**

## Class Info
**Location:** `framework/Collections/TListItemCollection.php`
**Namespace:** `Prado\Collections`

## Overview
TListItemCollection maintains a list of [TListItem](../Web/UI/WebControls/TListItem.md) objects for list controls like [TDropDownList](../Web/UI/WebControls/TDropDownList.md), [TListBox](../Web/UI/WebControls/TListBox.md), and [TCheckBoxList](../Web/UI/WebControls/TCheckBoxList.md).

## Inheritance

Extends [TList](./TList.md) with specific handling for `TListItem` objects.

## Key Features

- Only accepts `TListItem` objects or strings; any other item throws [TInvalidDataTypeException](../Exceptions/TInvalidDataTypeException.md) (`listitemcollection_item_invalid`)
- Creates a `TListItem` with that text when a string is added
- Provides `createListItem($index = -1)` (public; creates, adds or inserts, and returns a new item) and the protected `createNewListItem($text = null)` factory, which subclasses override to create their own item type
- Implements `loadState($state)` / `saveState()` for control state (`saveState()` returns the items array, or null when empty)

## Usage

```php
$items = new TListItemCollection();
$items->add('Option 1');  // Creates TListItem automatically
$items->add('Option 2');
$items->insertAt(0, 'New Option');

// Find by text
$index = $items->findIndexByText('Option 1');  // 0
```

## Key Methods

### insertAt

```php
public function insertAt($index, $item)
```

Inserts a `TListItem`, or a string that is converted to a `TListItem` with that text, at the specified index.

### Find methods

```php
public function findIndexByValue($value, $includeDisabled = true)
public function findIndexByText($text, $includeDisabled = true)
public function findItemByValue($value, $includeDisabled = true)
public function findItemByText($text, $includeDisabled = true)
```

The value or text is converted to a string and compared strictly (`===`) with each item's `getValue()` / `getText()`. The index methods return `-1` when nothing matches; the item methods return `null`. Disabled items are skipped when `$includeDisabled` is false.

## See Also

- [TListItem](../Web/UI/WebControls/TListItem.md) - Individual list item
- [TList](./TList.md) - Base collection class
