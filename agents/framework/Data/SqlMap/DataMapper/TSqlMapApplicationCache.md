# Data/SqlMap/DataMapper/TSqlMapApplicationCache

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapApplicationCache`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapApplicationCache.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapApplicationCache`

Delegates to the Prado application cache.

## Description

`TSqlMapApplicationCache` implements `ICache` by delegating to `Prado::getApplication()->getCache()`. It is the cache of the `Basic` implementation of [`TSqlMapCacheModel`](../Configuration/TSqlMapCacheModel.md). The constructor takes an optional `TSqlMapCacheModel`. Because the application cache has no flush-by-prefix, the class stores a `TList` of its keys in the application cache (the entry `keyList_<cacheModelId>`) so that `flush()` can delete them.

## Key Methods

### `get($key)`

Returns the cached value, or `null` when it is absent (a missing key is also removed from the key list).

### `set($key, $value, $expire = 0, $dependency = null)`

Stores a value in the application cache, records the key, and returns `true`.

### `delete($key)`

Removes one key from the cache and the key list; returns `true`.

### `flush()`

Deletes every recorded key and the key list.

### `add($id, $value, $expire = 0, $dependency = null)`

Not supported; throws `TSqlMapException` (`sqlmap_use_set_to_store_cache`).

## See Also

- [TSqlMapLruCache](./TSqlMapLruCache.md)
- [TSqlMapFifoCache](./TSqlMapFifoCache.md)
- [TSqlMapCache](./TSqlMapCache.md)

## Category

SqlMap DataMapper
