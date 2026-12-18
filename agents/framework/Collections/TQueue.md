# Collections/TQueue

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TQueue`**

## Class Info
**Location:** `framework/Collections/TQueue.php`
**Namespace:** `Prado\Collections`

## Overview
TQueue implements a FIFO (First-In-First-Out) queue data structure. Items are added to the end and removed from the front.

## Inheritance

Extends [TComponent](../TComponent.md) and implements `IteratorAggregate`, `Countable`. The constructor is `__construct($data = null)`; a non-null `$data` (array or `Traversable`) is loaded with `copyFrom()`. Methods declare no return types.

## Key Features

- FIFO queue operations
- `enqueue()` / `dequeue()` / `peek()`
- `contains()` to check for item existence
- Iterable via foreach; `getIterator()` returns an `\ArrayIterator` over a copy of the items, front to back (not a [TQueueIterator](./TQueueIterator.md))
- `getCount()` / `count()` return the number of items

## Usage

```php
$queue = new TQueue();

// Add items
$queue->enqueue('first');
$queue->enqueue('second');
$queue->enqueue('third');

// Check
echo $queue->getCount();  // 3
echo $queue->peek();      // 'first' (without removing)

// Remove items
echo $queue->dequeue();  // 'first'
echo $queue->dequeue();  // 'second'

$queue->contains('third');  // true
```

## Methods

### enqueue

```php
public function enqueue($item)
```

Adds an item to the back of the queue.

### dequeue

```php
public function dequeue()
```

Removes and returns the item at the front. Throws [TInvalidOperationException](../Exceptions/TInvalidOperationException.md) (`queue_empty`) if empty.

### peek

```php
public function peek()
```

Returns the front item without removing it. Throws [TInvalidOperationException](../Exceptions/TInvalidOperationException.md) (`queue_empty`) if empty.

### contains

```php
public function contains($item)
```

Checks if an item exists in the queue, using strict (`===`) comparison.

### clear

```php
public function clear()
```

Removes all items.

### toArray

```php
public function toArray()
```

Returns all items as an array, front first.

### copyFrom

```php
public function copyFrom($data)
```

Clears the queue and enqueues every item of an array or `Traversable`. Any other non-null value throws [TInvalidDataTypeException](../Exceptions/TInvalidDataTypeException.md) (`queue_data_not_iterable`).

## See Also

- [TQueueIterator](./TQueueIterator.md) - Iterator for the queue
- [TStack](./TStack.md) - LIFO stack
