# Data/Common/SUMMARY.md

Driver-agnostic interfaces and SQL base classes for database schema introspection and command building; each database driver has a subdirectory extending the SQL base classes.

## Interfaces

- **`IDataMetaData`** / **`IDbMetaData`** — schema handler contract; the `IDb` marker adds identifier quoting.
- **`IDataCriteriaBuilder`** / **`IDataCommandBuilder`** / **`IDbCommandBuilder`** — criteria factories, SQL-shaped CRUD and upsert factories, SQL-text helpers.
- **`IDataTableInfo`** / **`IDataColumn`** / **`IDbColumn`** — table and column metadata contracts.
- **`IDataHasSchema`** / **`IDataSchemalessTableInfo`** — capability markers (schema namespace; no authoritative columns).

## Classes

- **`TDbMetaData`** — abstract base for schema introspection; static factory `getInstance($connection)`; `getTableInfo()` caches, `clearTableInfo()` evicts.

- **`TDbCommandBuilder`** — base query builder for one table; CRUD, count, insert-or-ignore and upsert (MERGE helper), criteria factories, search with `ESCAPE`.

- **`TDbTableInfo`** — schema data for one table; `TMap` of columns, primary and foreign keys, schema-gated `getSchemaName()`.

- **`TDbTableColumn`** — schema data for one column; `getPHPType()`, `getParamType()`, `hasSequence()`, `getIsExcluded()`.

## Drivers

`Firebird/`, `Ibm/`, `Mysql/`, `Oracle/` (adds `TOracleDbCommand`), `Pgsql/`, `Sqlite/`, and `SqlSrv/` (replaces the removed `Mssql/`) each provide `T{Driver}MetaData`, `T{Driver}CommandBuilder`, `T{Driver}TableInfo`, and `T{Driver}TableColumn`.
