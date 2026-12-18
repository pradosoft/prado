# Data/Common/Pgsql/TPgsqlTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Pgsql](./INDEX.md) / **`TPgsqlTableColumn`**

## Class Info
**Location:** `framework/Data/Common/Pgsql/TPgsqlTableColumn.php`
**Namespace:** `Prado\Data\Common\Pgsql`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 3.1

## Overview
`TPgsqlTableColumn` is the column metadata created by [`TPgsqlMetaData`](./TPgsqlMetaData.md). It only overrides `getPHPType()`. A serial column is recognized through the inherited `getSequenceName()`/`hasSequence()`, which the metadata fills from the `nextval()` default.

## Type Mapping

`getPHPType()` compares the lower-cased `DbType` (parenthesized part removed):

| PHP type | PostgreSQL types |
|---|---|
| `integer` | `bit`, `bit varying`, `real`, `serial`, `int`, `integer` |
| `boolean` | `boolean` |
| `float` | `bigint`, `bigserial`, `double precision`, `money`, `numeric` |
| `string` | everything else (including `smallint`, `text`, `bytea`, `json`, `uuid`, arrays) |

`getParamType()` is inherited and follows `getPHPType()` (`float` columns bind as `PARAM_STR`).

## See Also

- [TDbTableColumn](../TDbTableColumn.md) - Base class and info keys
- [TPgsqlMetaData](./TPgsqlMetaData.md) - Populates the info array
