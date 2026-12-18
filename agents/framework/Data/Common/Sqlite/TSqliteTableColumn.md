# Data/Common/Sqlite/TSqliteTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Sqlite](./INDEX.md) / **`TSqliteTableColumn`**

## Class Info
**Location:** `framework/Data/Common/Sqlite/TSqliteTableColumn.php`
**Namespace:** `Prado\Data\Common\Sqlite`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 3.1

## Overview
`TSqliteTableColumn` is the column metadata created by [`TSqliteMetaData`](./TSqliteMetaData.md). `DbType` is the declared type in lowercase without its size (`VARCHAR(45)` becomes `varchar`).

## Type Mapping

`getPHPType()` looks the lower-cased declared type up in a type map, then falls back to `getAffinityType()` (@since 4.3.3), which applies the SQLite affinity rules in order:

| Declared type | PHP type |
|---|---|
| `int`, `integer`, `tinyint`, `smallint`, `mediumint`, `bigint`, `unsigned big int`, `int2`, `int8` | `integer` |
| `boolean`, `bool` | `boolean` |
| `real`, `double`, `double precision`, `float`, `numeric`, `decimal` | `float` |
| contains `int` | `integer` |
| contains `char`, `clob`, or `text` | `string` |
| contains `blob`, or no declared type | `string` |
| contains `real`, `floa`, or `doub` | `float` |
| anything else (NUMERIC affinity: `date`, `datetime`, `money`, ...) | `string` |

`getParamType()` is inherited and follows `getPHPType()`: `integer` is `PARAM_INT`, `boolean` is `PARAM_BOOL`, anything else `PARAM_STR`.

## Auto-Increment

`getAutoIncrement()` and `hasSequence()` are true only for a lone `INTEGER PRIMARY KEY`, the rowid alias. `getSequenceName()` stays null.

## Change Log

- 4.3.3 — `getPHPType()` maps SQLite types and type affinity; the type map was empty, so every column was `string`.

## See Also

- [TDbTableColumn](../TDbTableColumn.md) - Base class and info keys
- [TSqliteMetaData](./TSqliteMetaData.md) - Populates the info array
