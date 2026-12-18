# Data/SqlMap/DataMapper/TSqlMapLruCache

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapLruCache`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapLruCache.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapLruCache`

Least Recently Used (LRU) cache implementation.

## Description

`TSqlMapLruCache` implements an LRU eviction cache on top of [`TSqlMapCache`](./TSqlMapCache.md): `get()` moves the key to the most-recent end of the key list, and `set()` removes the least recently used key and its value when the list exceeds `CacheSize` (default 100). `get()` returns `null` for a missing key.

## Key Methods

### `get($key)`

Returns the cached value, or `null` when absent.

### `set($key, $value, $expire = 0, $dependency = null)`

Stores a value and evicts as described above; returns `true`. `$expire` and `$dependency` are ignored.

`flush()` and `delete($key)` are inherited from `TSqlMapCache`.

## See Also

- [TSqlMapFifoCache](./TSqlMapFifoCache.md)
- [TSqlMapApplicationCache](./TSqlMapApplicationCache.md)
- [TSqlMapCache](./TSqlMapCache.md)

## Category

SqlMap DataMapper
