# Data/Common/Ibm/TIbmTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Ibm](./INDEX.md) / **`TIbmTableColumn`**

## Class Info
**Location:** `framework/Data/Common/Ibm/TIbmTableColumn.php`
**Namespace:** `Prado\Data\Common\Ibm`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 4.3.3

## Overview
`TIbmTableColumn` is the column metadata created by [`TIbmMetaData`](./TIbmMetaData.md). It maps DB2 SQL types to PHP primitive types and reports IDENTITY columns as sequences.

## Type Mapping

`getPHPType()` compares the lower-cased `DbType`:

| PHP Type | DB2 Types |
|----------|-----------|
| `integer` | `integer`, `int`, `bigint`, `smallint` |
| `boolean` | `boolean` |
| `float` | `double`, `real`, `float`, `decimal`, `numeric`, `decfloat` |
| `string` | All other types (`char`, `varchar`, `date`, `time`, `timestamp`, `blob`, `clob`, etc.) |

## Members

| Method | Return | Description |
|--------|--------|-------------|
| `getPHPType()` | `string` | Returns the PHP primitive type for this column (type names lowercased before lookup). |
| `getAutoIncrement()` | `bool` | `true` if this is an IDENTITY column (`SYSCAT.COLUMNS.IDENTITY = 'Y'`). |
| `hasSequence()` | `bool` | Alias for `getAutoIncrement()`. [`TIbmCommandBuilder`](./TIbmCommandBuilder.md) uses it to detect last-insert-ID support. |

`getParamType()` is inherited and follows `getPHPType()` (`float` columns bind as `PARAM_STR`). `getSequenceName()` stays null.

## See Also

- [TIbmMetaData](./TIbmMetaData.md) - Creates instances of this class
- [TDbTableColumn](../TDbTableColumn.md) - Base class
