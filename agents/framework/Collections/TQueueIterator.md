# Collections/TQueueIterator

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TQueueIterator`**

## Class Info
**Location:** `framework/Collections/TQueueIterator.php`
**Namespace:** `Prado\Collections`

## Overview
Iterator over a list-style array by position (`0..count-1`). [TQueue](./TQueue.md) does not use it; `TQueue::getIterator()` returns an `\ArrayIterator`. The item count is read once in the constructor.

## Implementation

Implements `\Iterator`; the constructor keeps a reference to the array it is given.

## Constructor

```php
public function __construct(&$data)
```

Takes a reference to the data array (untyped parameter) and records `count($data)`.

## Iterator Methods

- `rewind()` - Reset to beginning
- `key()` - Return current index
- `current()` - Return item at current position
- `next()` - Advance index
- `valid()` - Check if still within bounds

## Usage

Typically not used directly; `foreach` over a TQueue uses an `\ArrayIterator`:

```php
$data = ['a', 'b'];
foreach (new TQueueIterator($data) as $item) {
    echo $item;
}
```

## See Also

- [TQueue](./TQueue.md) - The queue using this iterator
