# Data/SqlMap/DataMapper/TSqlMapFifoCache

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapFifoCache`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapFifoCache.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapFifoCache`

First In, First Out (FIFO) cache implementation.

## Description

`TSqlMapFifoCache` implements a FIFO eviction cache on top of [`TSqlMapCache`](./TSqlMapCache.md): `set()` appends the key to the key list and, when the list exceeds `CacheSize` (default 100), removes the oldest key and its value. Reading does not change the eviction order.

## Key Methods

### `get($key)`

Returns the cached value, or `null` when absent.

### `set($key, $value, $expire = 0, $dependency = null)`

Stores a value and evicts as described above; returns `true`. `$expire` and `$dependency` are ignored.

`flush()` and `delete($key)` are inherited from `TSqlMapCache`.

## See Also

- [TSqlMapLruCache](./TSqlMapLruCache.md)
- [TSqlMapApplicationCache](./TSqlMapApplicationCache.md)
- [TSqlMapCache](./TSqlMapCache.md)

## Category

SqlMap DataMapper
