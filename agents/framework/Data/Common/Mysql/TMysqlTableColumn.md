# Data/Common/Mysql/TMysqlTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Mysql](./INDEX.md) / **`TMysqlTableColumn`**

## Class Info
**Location:** `framework/Data/Common/Mysql/TMysqlTableColumn.php`
**Namespace:** `Prado\Data\Common\Mysql`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 3.1

## Overview
`TMysqlTableColumn` is the column metadata created by [`TMysqlMetaData`](./TMysqlMetaData.md). It maps MySQL types to PHP primitives and reports `auto_increment` columns as sequences.

## Type Mapping

`getPHPType()` strips `unsigned` and `zerofill` from the lower-cased `DbType`, then maps:

| PHP type | MySQL types |
|---|---|
| `boolean` | `tinyint` with `ColumnSize` 1 or raw type `tinyint(1)`; the bare `boolean`/`bool` keywords as a fallback |
| `integer` | `bit`, `tinyint`, `smallint`, `mediumint`, `int`, `integer`, `bigint` |
| `float` | `float`, `double`, `double precision`, `decimal`, `dec`, `numeric`, `fixed` |
| `string` | everything else |

`getParamType()` is inherited and follows `getPHPType()` (`float` columns bind as `PARAM_STR`).

## Additional Members

| Member | Description |
|---|---|
| `getColumnType(): ?string` | Raw `Type` string from `SHOW FULL FIELDS`, e.g. `varchar(255)`, `tinyint(1)` (@since 4.3.3). |
| `getAutoIncrement(): bool` | True when the column has `auto_increment`; default false. |
| `hasSequence(): bool` | Overridden to return `getAutoIncrement()`. `getSequenceName()` stays null. |
| `getDbTypeValues(): ?array` | The `enum`/`set` value list; null for other types. The scaffold uses it to render choices. |

## See Also

- [TDbTableColumn](../TDbTableColumn.md) - Base class and info keys
- [TMysqlMetaData](./TMysqlMetaData.md) - Populates the info array
