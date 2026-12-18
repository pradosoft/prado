# Data/SqlMap/Statements/TCachingStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TCachingStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TCachingStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TCachingStatement`

Wrapper statement that adds caching support.

## Description

`TCachingStatement` extends `TComponent` and implements [`IMappedStatement`](./IMappedStatement.md). `TSqlMapXmlMappingConfiguration` wraps a `<select>` mapped statement in it when the statement has a `cacheModel`. The constructor takes the wrapped `TMappedStatement`; `getID()`, `getStatement()`, `getManager()` and `executeInsert()` delegate to it.

`executeQueryForObject()`, `executeQueryForList()` and `executeQueryForMap()` build the SQL command, derive the key with [`TSqlMapCacheKey`](../Configuration/TSqlMapCacheKey.md) (a hash of the cloned command plus the parameter, `$skip`/`$max` or the map key/value properties), look it up in the statement's cache model (`getStatement()->getCache()`), and run the wrapped statement's `runQueryFor*()` only on a miss, then store the result. `executeUpdate()` is delegated to the wrapped statement.

## See Also

- [TMappedStatement](./TMappedStatement.md)
- [IMappedStatement](./IMappedStatement.md)
- [TSqlMapCacheModel](../Configuration/TSqlMapCacheModel.md)

## Category

SqlMap Statements

## Change Log

- 4.3.3 — `executeInsert()` delegates to its mapped statement; it called itself until the stack overflowed.
