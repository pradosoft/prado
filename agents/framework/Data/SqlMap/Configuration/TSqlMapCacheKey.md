# Data/SqlMap/Configuration/TSqlMapCacheKey

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapCacheKey`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapCacheKey.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapCacheKey`

Generates unique cache keys for statements.

## Description

`TSqlMapCacheKey` is a plain class that builds a cache key from any PHP value. The constructor serializes the value (`serialize($object)`) and stores the hexadecimal `crc32` of the result; `getHash()` returns that string. `TCachingStatement` passes `[clone($sqlCommand), $parameter]`, so the key depends on the generated SQL command and on the parameter object. `crc32` is not collision resistant, so two different queries can share a key in rare cases.

## See Also

- [TSqlMapCacheModel](./TSqlMapCacheModel.md)

## Category

SqlMap Configuration
