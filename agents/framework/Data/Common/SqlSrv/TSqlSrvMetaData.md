# Data/Common/SqlSrv/TSqlSrvMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [SqlSrv](./INDEX.md) / **`TSqlSrvMetaData`**

## Class Info
**Location:** `framework/Data/Common/SqlSrv/TSqlSrvMetaData.php`
**Namespace:** `Prado\Data\Common\SqlSrv`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 4.3.3 (replaces the removed `Mssql` classes)

## Overview
`TSqlSrvMetaData` introspects Microsoft SQL Server tables and views from `INFORMATION_SCHEMA` into [`TSqlSrvTableInfo`](./TSqlSrvTableInfo.md) objects with [`TSqlSrvTableColumn`](./TSqlSrvTableColumn.md) columns. It is selected for the PDO `sqlsrv` and `dblib` drivers by `TDbDriverCapabilities::getMetaDataClass()`. The `Mssql` classes it replaces are removed.

## Introspection

| Information | Source |
|---|---|
| Columns and table | `INFORMATION_SCHEMA.TABLES` joined to `INFORMATION_SCHEMA.COLUMNS`, ordered by `ORDINAL_POSITION`, plus `columnproperty(..., 'IsIdentity')` |
| Primary keys | `KEY_COLUMN_USAGE` joined to `TABLE_CONSTRAINTS` (`PRIMARY KEY`) in the current database (`DB_NAME()`) |
| Foreign keys | `REFERENTIAL_CONSTRAINTS` joined to two `KEY_COLUMN_USAGE` aliases, as `['table' => ..., 'keys' => [col => refcol]]` |
| View flag | `TABLE_TYPE = 'VIEW'` |

`getCatalogSchemaTableName()` strips `[`, `]`, and `"` and splits the name: `table`, `schema.table`, or `catalog.schema.table`; a missing schema or catalog is not added to the query. A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`.

## Column Info Built

`processColumn()` fills `ColumnName` (`[bracket]`-quoted), `ColumnId`, `ColumnIndex` (zero-based), `AllowNull` (`IS_NULLABLE` not `NO`), `DefaultValue` (`COLUMN_DEFAULT`), `AutoIncrement` (`IsIdentity` is `'1'`), `IsPrimaryKey`, `IsForeignKey`, `DbType` (`DATA_TYPE`), `ColumnSize` (`CHARACTER_MAXIMUM_LENGTH`), `NumericPrecision`, and `NumericScale`. `createNewTableInfo()` also stores `CatalogName`, `SchemaName`, `TableName`, and `IsView`.

## Identifier Quoting

`quoteTableName()` and `quoteColumnName()` wrap names in brackets; `quoteColumnAlias()` uses double quotes. A dotted table name is quoted per segment.

## Table Names

`DEFAULT_SCHEMA` is `'dbo'`. `findTableNames($schema = 'dbo')` lists `BASE TABLE` rows of `INFORMATION_SCHEMA.TABLES` in the schema; names of `dbo` are returned bare and names of another schema as `schema.table`. Unlike the base contract, `''` is not treated as the default schema.

## See Also

- [TDbMetaData](../TDbMetaData.md) - Base class
- [TSqlSrvTableInfo](./TSqlSrvTableInfo.md) - Table info created
- [TSqlSrvTableColumn](./TSqlSrvTableColumn.md) - Column objects created
