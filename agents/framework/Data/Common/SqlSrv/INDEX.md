# Data/Common/SqlSrv/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`SqlSrv`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

Microsoft SQL Server driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `sqlsrv`, `dblib`). These classes replace the removed `Prado\Data\Common\Mssql` classes and `TMssqlScaffoldInput` is now `TSqlSrvScaffoldInput`.

## Classes

- **[`TSqlSrvMetaData`](./TSqlSrvMetaData.md)** — Extends `TDbMetaData`. `INFORMATION_SCHEMA` queries for columns, keys, and views; `catalog.schema.table` names; bracket quoting; `DEFAULT_SCHEMA` is `dbo`.

- **[`TSqlSrvTableInfo`](./TSqlSrvTableInfo.md)** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Adds `getCatalogName()`; full name is `[catalog].[schema].[table]`.

- **[`TSqlSrvTableColumn`](./TSqlSrvTableColumn.md)** — Extends `TDbTableColumn`. Always `string` PHP type; identity columns report `hasSequence()`; `timestamp` columns are excluded from writes.

- **[`TSqlSrvCommandBuilder`](./TSqlSrvCommandBuilder.md)** — Extends `TDbCommandBuilder`. `TOP` or `OFFSET`/`FETCH` paging, `MERGE` upsert family, `@@Identity` last insert id.

## Conventions

- SQL Server quotes identifiers with `[brackets]`, but column aliases with double quotes.
- Paging uses `TOP` for a limit and `OFFSET ... FETCH NEXT` (SQL Server 2012+) with an offset.
- Upsert and insert-or-ignore require an active transaction.
- `getLastInsertID()` uses `SELECT @@Identity`.
