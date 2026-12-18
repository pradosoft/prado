# Collections/TCollectionSubscription

### Directories
[framework](../INDEX.md) / [Collections](./INDEX.md) / **`TCollectionSubscription`**

## Class Info
**Location:** `framework/Collections/TCollectionSubscription.php`
**Namespace:** `Prado\Collections`
**Extends:** [`TArraySubscription`](./TArraySubscription.md)
**Since:** 4.3.0

## Overview
TCollectionSubscription provides subscription to ArrayAccess collections without passing by reference. Unlike [TArraySubscription](./TArraySubscription.md) which works with PHP arrays, this class works only with ArrayAccess objects.

## Inheritance

Extends [TArraySubscription](./TArraySubscription.md) and provides the same functionality, but the constructor takes the collection by value (`?ArrayAccess $collection`), not by reference. The constructor signature is `__construct(?ArrayAccess $collection = null, mixed $key = null, mixed $item = null, null|int|float $priority = null, null|bool|int $isAssociative = 1, ?bool $autoSubscribe = null)`. It adds `getCollection(bool $weak = false): null|ArrayAccess|WeakReference` and `setCollection(?ArrayAccess $value): static`, which delegate to `getArray()` / `setArray()`. As in the parent, a key or item given to the constructor subscribes the item automatically.

## Usage

```php
$collection = new TMap();
$subscription = new TCollectionSubscription($collection, 'key', 'value');

$subscription->subscribe();
echo $collection['key'];  // 'value'

$subscription->unsubscribe();
echo $collection['key'];  // null
```

## Key Difference from TArraySubscription

- [TArraySubscription](./TArraySubscription.md) - Works with PHP arrays by reference
- `TCollectionSubscription` - Works with ArrayAccess objects without reference

## See Also

- [TArraySubscription](./TArraySubscription.md) - Parent class that works with PHP arrays
- [TPriorityPropertyTrait](./TPriorityPropertyTrait.md) - Used for priority support
