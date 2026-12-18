# Data/SqlMap/DataMapper/TSqlMapCache

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapCache`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapCache.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapCache`

Abstract base for statement-level result caches.

## Description

`TSqlMapCache` is the abstract base class (implements `Prado\Caching\ICache`) of the in-memory SqlMap caches [`TSqlMapFifoCache`](./TSqlMapFifoCache.md) and [`TSqlMapLruCache`](./TSqlMapLruCache.md). It keeps the values in a `TMap` and the key order in a `TList`. The constructor takes an optional `TSqlMapCacheModel`.

## Properties

### `CacheSize`

Maximum number of entries; default `100`. Setting `0` (or a non-numeric value) resets it to `100`.

## Methods

```php
public function __construct($cacheModel = null)
public function delete($key)      // removes the entry and returns the removed value
public function flush()           // clears values and key list
public function add($id, $value, $expire = 0, $dependency = null)   // throws TSqlMapException (sqlmap_use_set_to_store_cache)
abstract public function get($key)                                   // from ICache; implemented by the subclasses
abstract public function set($key, $value, $expire = 0, $dependency = null)   // from ICache; implemented by the subclasses
```

The subclasses implement `get()` and `set()`; there is no `put()` method.

## See Also

- [TSqlMapLruCache](./TSqlMapLruCache.md)
- [TSqlMapFifoCache](./TSqlMapFifoCache.md)
- [TSqlMapApplicationCache](./TSqlMapApplicationCache.md)

## Category

SqlMap DataMapper
