# Data/Common/Ibm/TIbmMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Ibm](./INDEX.md) / **`TIbmMetaData`**

## Class Info
**Location:** `framework/Data/Common/Ibm/TIbmMetaData.php`
**Namespace:** `Prado\Data\Common\Ibm`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 4.3.3

## Overview
`TIbmMetaData` introspects IBM DB2 tables and views from the `SYSCAT.*` catalog views into [`TIbmTableInfo`](./TIbmTableInfo.md) objects with [`TIbmTableColumn`](./TIbmTableColumn.md) columns. It is selected for the PDO `ibm` driver by `TDbDriverCapabilities::getMetaDataClass()`. It requires the `pdo_ibm` extension and is tested against DB2 LUW 9.7+.

A schema is required for every table lookup: the one in a `schema.table` name, otherwise `DefaultSchema`. Names are upper-cased for the catalog queries; column ids and key column names are returned lower-cased.

## Introspection

| Information | Source |
|---|---|
| Columns | `SYSCAT.COLUMNS` (`COLNO`, `COLNAME`, `TYPENAME`, `LENGTH`, `SCALE`, `NULLS`, `DEFAULT`, `IDENTITY`) for the schema and table |
| Primary keys | `SYSCAT.KEYCOLUSE` joined to `SYSCAT.TABCONST` (`TYPE = 'P'`), in `COLSEQ` order |
| Foreign keys | `SYSCAT.REFERENCES` joined to `SYSCAT.KEYCOLUSE`, as `['table' => ..., 'keys' => [col => refcol]]` with lower-cased names |
| View flag | `SYSCAT.TABLES.TYPE = 'V'` |

A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`.

## Column Info Built

`processColumn()` fills `ColumnId` (lower-cased), `ColumnName` (`"UPPER"`, double-quoted), `ColumnIndex`, `AllowNull` (`NULLS = 'Y'`), `AutoIncrement` (`IDENTITY = 'Y'`), `DefaultValue` (non-empty `DEFAULT`), `IsPrimaryKey`, `IsForeignKey`, and `DbType` (lower-cased `TYPENAME`). For `decimal`, `numeric`, `decfloat`, `float`, `double`, and `real`, `LENGTH` becomes `NumericPrecision` and a positive `SCALE` becomes `NumericScale`; any other type with a positive `LENGTH` gets `ColumnSize`.

## Properties

| Property | Description |
|----------|-------------|
| `DefaultSchema` | Schema used when no schema prefix is given. Unset, it resolves on first read from `VALUES CURRENT SCHEMA`. `setDefaultSchema()` upper-cases the value. |

## Methods

| Method | Description |
|--------|-------------|
| `createTableInfo($table)` | Queries `SYSCAT.COLUMNS` to build [`TIbmTableInfo`](./TIbmTableInfo.md). Supports `schema.table` notation. |
| `findTableNames($schema = '')` | Lower-cased base table names (`TYPE = 'T'`, views excluded) of the schema; `''` means `DefaultSchema`. Names of the default schema are bare; names of another schema are prefixed `schema.`. |
| `getConstraintKeys($schemaName, $tableName)` | Returns `[$primary, $foreign]` from `SYSCAT.KEYCOLUSE`, `SYSCAT.TABCONST`, `SYSCAT.REFERENCES`. |
| `quoteTableName($name)`, `quoteColumnName($name)`, `quoteColumnAlias($name)` | Wrap the name in double quotes; a dotted table name is quoted per segment: `"SCHEMA"."TABLE"`. |

## Gotchas

- Identifier names must not contain double-quote characters; `assertIdentifier()` throws `TDbException` if they do.
- `findTableNames()` returns only base tables, not views.

## See Also

- [TIbmTableInfo](./TIbmTableInfo.md) - Table metadata container
- [TIbmTableColumn](./TIbmTableColumn.md) - Column metadata
- [TIbmCommandBuilder](./TIbmCommandBuilder.md) - Query builder
- [TDbMetaData](../TDbMetaData.md) - Base class
