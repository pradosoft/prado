# Collections/TPagedMapIterator

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TPagedMapIterator`**

## Class Info
**Location:** `framework/Collections/TPagedMapIterator.php`
**Namespace:** `Prado\Collections`

## Overview
Iterator for traversing items in a paged TMap. Used by [TPagedDataSource](./TPagedDataSource.md) to iterate over a specific page of items in a map.

## Implementation

Implements `\Iterator`. The `$count` is clamped to the items remaining in the map. The constructor obtains `$map->getIterator()`; `rewind()` advances it `$startIndex` steps, so seeking is linear.

## Constructor

```php
public function __construct(TMap $map, $startIndex, $count)
```

- `$map` - The TMap to iterate
- `$startIndex` - Starting index for this page
- `$count` - Number of items to iterate

## Iterator Methods

- `rewind()` - Reset to start of page
- `key()` - Return the map key of the current item
- `current()` - Return item at current position
- `next()` - Advance to next item
- `valid()` - Check if still within page bounds

## Usage

```php
$iterator = new TPagedMapIterator($map, 0, 10);  // First page
foreach ($iterator as $key => $value) {
    // Iterates first 10 items
}
```

## See Also

- [TPagedDataSource](./TPagedDataSource.md) - Uses this iterator
- [TPagedListIterator](./TPagedListIterator.md) - Similar for TList
