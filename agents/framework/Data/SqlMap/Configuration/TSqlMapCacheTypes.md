# Data/SqlMap/Configuration/TSqlMapCacheTypes

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapCacheTypes`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapCacheTypes.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapCacheTypes`

Constants for cache model types.

## Description

`TSqlMapCacheTypes` provides constants for valid cache model types.

Extends `Prado\TEnumerable`; `TSqlMapCacheModel::setImplementation()` validates its value against these constants (unless a custom type was registered with `TSqlMapCacheModel::registerCacheType()`).

## Constants

| Constant | Value |
|----------|-------|
| `Basic` | `'Basic'` |
| `FIFO` | `'FIFO'` |
| `LRU` | `'LRU'` |

## See Also

- [TSqlMapCacheModel](./TSqlMapCacheModel.md)

## Category

SqlMap Configuration
