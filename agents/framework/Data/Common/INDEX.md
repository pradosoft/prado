# Data/Common/INDEX.md

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / **`Common`**

### Driver Subdirectories

| Directory | Purpose (eg. Driver and Name) |
|---|---|
| [`../`](../INDEX.md) | Data Directory |
| [`Firebird/`](Firebird/INDEX.md) | Firebird / InterBase - `firebird`, `interbase` |
| [`Ibm/`](Ibm/INDEX.md) | IBM DB2 - `ibm` |
| [`Mysql/`](Mysql/INDEX.md) | MySQL / MariaDB - `mysql` |
| [`Oracle/`](Oracle/INDEX.md) | Oracle - `oci` |
| [`Pgsql/`](Pgsql/INDEX.md) | PostgreSQL - `pgsql` |
| [`Sqlite/`](Sqlite/INDEX.md) | SQLite - `sqlite`, `sqlite2` |
| [`SqlSrv/`](SqlSrv/INDEX.md) | SQL Server - `sqlsrv`, `dblib` (replaces the removed `Mssql/` classes) |

Each subdirectory contains `T{Driver}MetaData`, `T{Driver}CommandBuilder`, `T{Driver}TableInfo`, and `T{Driver}TableColumn`; `Oracle/` also has `TOracleDbCommand`.

## Purpose

Driver-agnostic interfaces and SQL base classes for schema introspection and command building. The `IData*` interfaces are the portable contract that SQL and non-SQL drivers (Prado Data plugins) implement; the `IDb*` interfaces are SQL/PDO discovery markers that extend them; the `TDb*` classes are the SQL implementation that each driver subdirectory extends. See [ADR-001](../ADR-001-data-subsystem-abstraction.md) for the layering and [MANUAL_FOR_COMMON_SQL_BUILDER](./MANUAL_FOR_COMMON_SQL_BUILDER.md) for a long-form guide.

## Interfaces

| Interface | Role |
|---|---|
| [`IDataMetaData`](./IDataMetaData.md) | Schema handler: `getDbConnection()`, `getTableInfo()`, `createCommandBuilder()`, `findTableNames()`. Third-party drivers supply a class through the `fxDataGetMetaDataClass` event. (@since 4.3.3) |
| [`IDbMetaData`](./IDbMetaData.md) | Extends `IDataMetaData` with `quoteTableName()`, `quoteColumnName()`, `quoteColumnAlias()`. (@since 4.3.3) |
| [`IDataCriteriaBuilder`](./IDataCriteriaBuilder.md) | Portable criteria-based command and criteria factories shared by SQL and document drivers. (@since 4.4.0) |
| [`IDataCommandBuilder`](./IDataCommandBuilder.md) | Extends `IDataCriteriaBuilder` with the SQL-shaped CRUD factories, upsert family, binding helpers, `setDbConnection()`, `setTableInfo()`, and `tableExists()`. (@since 4.3.3) |
| [`IDbCommandBuilder`](./IDbCommandBuilder.md) | Extends `IDataCommandBuilder` with SQL-text helpers: `applyLimitOffset()`, `applyOrdering()`, `getSearchExpression()`, `getSelectFieldList()`, `applyCriterias()`, `getIndexCondition()`. (@since 4.3.3) |
| [`IDataTableInfo`](./IDataTableInfo.md) | Table metadata: names, columns, primary and foreign keys, `createCommandBuilder()`. (@since 4.3.3) |
| [`IDataColumn`](./IDataColumn.md) | Column metadata: names, types, `getParamType()`, default, sequence, exclusion, primary key. (@since 4.3.3) |
| [`IDbColumn`](./IDbColumn.md) | Extends `IDataColumn` for PDO columns; adds the deprecated `getPdoType()`. (@since 4.3.3) |
| [`IDataHasSchema`](./IDataHasSchema.md) | Empty marker for table infos whose engine has a schema namespace (replaces `IDbHasSchema`). (@since 4.3.3) |
| [`IDataSchemalessTableInfo`](./IDataSchemalessTableInfo.md) | Optional capability of a table info with no authoritative columns, such as a MongoDB collection. (@since 4.4.0) |

## Classes

- **[`TDbMetaData`](./TDbMetaData.md)** — Abstract base for schema introspection; implements `IDbMetaData`. `TDbMetaData::getInstance($connection)` resolves the driver class through `TDbDriverCapabilities::getMetaDataClass()` (raising `fxDataGetMetaDataClass` for unknown drivers and plugin connections); `getTableInfo()` caches per table and `clearTableInfo()` evicts. Subclasses implement `createTableInfo()` and `findTableNames()`.

- **[`TDbCommandBuilder`](./TDbCommandBuilder.md)** — Base command builder for one table; implements `IDbCommandBuilder`. CRUD and count commands, the insert-or-ignore and upsert family (base throws; drivers override; MERGE helper `buildMergeStatement()`), criteria factories, index conditions, and LIKE search with an `ESCAPE` clause.

- **[`TDbTableInfo`](./TDbTableInfo.md)** — Schema data for one table; implements `IDataTableInfo`. A `TMap` of `TDbTableColumn` objects, primary and foreign keys, schema-gated `getSchemaName()`, and `createCommandBuilder()`.

- **[`TDbTableColumn`](./TDbTableColumn.md)** — Schema data for one column; implements `IDbColumn`. Info-array getters, `getPHPType()`, `getParamType()`, `hasSequence()`, `getIsExcluded()`.

## Driver Comparison

| Driver | Quoting | Paging | Insert-or-ignore / upsert | Last insert id | Schema |
|---|---|---|---|---|---|
| [MySQL](./Mysql/INDEX.md) | backticks | `LIMIT`/`OFFSET` (base) | `INSERT IGNORE` / `ON DUPLICATE KEY UPDATE` | base (`auto_increment`) | yes |
| [PostgreSQL](./Pgsql/INDEX.md) | double quotes | `LIMIT`/`OFFSET` (base) | `ON CONFLICT` | base (serial sequence) | yes |
| [SQLite](./Sqlite/INDEX.md) | double quotes | `LIMIT`/`OFFSET` | `INSERT OR IGNORE` / `ON CONFLICT` | base (rowid alias) | no |
| [SQL Server](./SqlSrv/INDEX.md) | brackets | `TOP`, or `OFFSET`/`FETCH` | `MERGE` (transaction required) | `@@Identity` | yes |
| [Oracle](./Oracle/INDEX.md) | none (identifiers unquoted) | `ROW_NUMBER()` wrapper, or `OFFSET`/`FETCH` | `MERGE` from `DUAL` (transaction required) | none | yes |
| [IBM DB2](./Ibm/INDEX.md) | double quotes | `FETCH FIRST`, `OFFSET`/`FETCH NEXT`, `ROW_NUMBER()` | `MERGE` (transaction required) | `IDENTITY_VAL_LOCAL()` | yes |
| [Firebird](./Firebird/INDEX.md) | double quotes (upper case) | `SELECT FIRST n SKIP m` | `MERGE` from `RDB$DATABASE` (transaction required) | `INSERT ... RETURNING` | no |

## Patterns & Gotchas

- **Go through `TDbMetaData::getInstance($conn)`** — never instantiate a driver class directly; the factory selects the class and handles the third-party `fxDataGetMetaDataClass` fallback.
- **`getTableInfo()` caches** — repeated calls return the same object; call `clearTableInfo()` after a DDL change.
- **Identifier quoting** — each driver quotes differently; use the column's `getColumnName()` and the table info's `getTableFullName()` rather than building quoted names by hand.
- **`IsExcluded`** — columns whose `getIsExcluded()` is true are omitted from INSERT/UPDATE (for example SQL Server `timestamp`).
- **Code against the interfaces** — use `IDataCommandBuilder`/`IDataTableInfo` for portable code and the `IDb*` markers only where SQL text is composed.
- **Removed `Mssql` classes** — `Prado\Data\Common\Mssql` (deprecated empty subclasses of `SqlSrv`) are removed; `TSqlSrv*` replace them.
