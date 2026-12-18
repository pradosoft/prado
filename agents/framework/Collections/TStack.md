# Collections/TStack

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TStack`**

## Class Info
**Location:** `framework/Collections/TStack.php`
**Namespace:** `Prado\Collections`

## Overview
TStack implements a LIFO (Last-In-First-Out) stack data structure. Items are added to and removed from the top.

## Inheritance

Extends [TComponent](../TComponent.md) and implements `IteratorAggregate`, `Countable`. The constructor is `__construct($data = null)`; a non-null `$data` (array or `Traversable`) is loaded with `copyFrom()`. Methods declare no return types.

## Key Features

- LIFO stack operations
- `push()` / `pop()` / `peek()`
- `contains()` to check for item existence
- Iterable via foreach; `getIterator()` returns an `\ArrayIterator` over the items in push order (bottom to top, not pop order)
- `getCount()` / `count()` return the number of items

## Usage

```php
$stack = new TStack();

// Add items
$stack->push('first');
$stack->push('second');
$stack->push('third');

// Check
echo $stack->getCount();  // 3
echo $stack->peek();      // 'third' (without removing)

// Remove items
echo $stack->pop();  // 'third'
echo $stack->pop();  // 'second'

$stack->contains('first');  // true
```

## Methods

### push

```php
public function push($item)
```

Pushes an item onto the stack.

### pop

```php
public function pop()
```

Pops and returns the top item. Throws [TInvalidOperationException](../Exceptions/TInvalidOperationException.md) (`stack_empty`) if empty.

### peek

```php
public function peek()
```

Returns the top item without removing it. Throws [TInvalidOperationException](../Exceptions/TInvalidOperationException.md) (`stack_empty`) if empty.

### contains

```php
public function contains($item)
```

Checks if an item exists in the stack, using strict (`===`) comparison.

### clear

```php
public function clear()
```

Removes all items.

### toArray

```php
public function toArray()
```

Returns all items as an array, bottom of the stack first.

### copyFrom

```php
public function copyFrom($data)
```

Clears the stack and pushes every item of an array or `Traversable` in order. Any other non-null value throws [TInvalidDataTypeException](../Exceptions/TInvalidDataTypeException.md) (`stack_data_not_iterable`).

## See Also

- [TQueue](./TQueue.md) - FIFO queue
