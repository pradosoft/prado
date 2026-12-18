# Data/Common/SqlSrv/SUMMARY.md

Microsoft SQL Server driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `sqlsrv`, `dblib`). These classes replace the removed `Prado\Data\Common\Mssql` classes and `TMssqlScaffoldInput` is now `TSqlSrvScaffoldInput`.

## Classes

- **`TSqlSrvMetaData`** — Extends `TDbMetaData`. `INFORMATION_SCHEMA` queries for columns, keys, and views; `catalog.schema.table` names; bracket quoting; `DEFAULT_SCHEMA` is `dbo`.

- **`TSqlSrvTableInfo`** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Adds `getCatalogName()`; full name is `[catalog].[schema].[table]`.

- **`TSqlSrvTableColumn`** — Extends `TDbTableColumn`. Always `string` PHP type; identity columns report `hasSequence()`; `timestamp` columns are excluded from writes.

- **`TSqlSrvCommandBuilder`** — Extends `TDbCommandBuilder`. `TOP` or `OFFSET`/`FETCH` paging, `MERGE` upsert family, `@@Identity` last insert id.
