# Data/SqlMap/DataMapper/TObjectProxy

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TObjectProxy`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TObjectProxy.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TObjectProxy`

Generic proxy that intercepts property access for lazy loading.

## Description

`TObjectProxy` is a plain class that wraps an object and a handler. Its `__call($method, $params)` relays a method call to `$handler->intercept($method, $params)` when `$handler->hasMethod($method)` is true, and calls the wrapped object otherwise. It does not intercept property access. `TLazyLoadList::newInstance()` returns one around the lazily loaded list, so the first list method call (for example `count()`) triggers the nested select.

## See Also

- [TLazyLoadList](./TLazyLoadList.md)

## Category

SqlMap DataMapper
