# Data/IDataConnection

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`IDataConnection`**

## Interface Info
**Location:** `framework/Data/IDataConnection.php`
**Namespace:** `Prado\Data`
**Since:** 4.3.3

## Overview

`IDataConnection` defines the common interface for a data-store connection. It is the driver-agnostic entry point of the Data layer: SQL/PDO connections ([`TDbConnection`](./TDbConnection.md)) and non-SQL connections (for example `TMongoConnection` from the prado-mongodb plugin) both implement it, so DataGateway, ActiveRecord, caching, cron, and i18n target this single contract. [`TDbConnection`](./TDbConnection.md) also implements the PDO-specific extension [`IDbConnection`](./IDbConnection.md).

For SQL drivers the `$query` argument of `createCommand()` is a SQL string; a non-SQL driver interprets it by its own semantics.

## Portability Roadmap

The `IData*` family is the complete driver-agnostic contract. A third-party driver becomes a drop-in replacement for the SQL/PDO stack by implementing the **required** interfaces; the optional `IDb*` markers advertise PDO capabilities and apply to SQL-backed drivers only.

| Group | Interfaces |
|-------|-----------|
| Required | `IDataConnection` (this), [`IDataCommand`](./IDataCommand.md), [`IDataReader`](./IDataReader.md), [`IDataTransaction`](./IDataTransaction.md), [`IDataMetaData`](./Common/IDataMetaData.md), [`IDataTableInfo`](./Common/IDataTableInfo.md), [`IDataColumn`](./Common/IDataColumn.md), [`IDataCommandBuilder`](./Common/IDataCommandBuilder.md) (extends [`IDataCriteriaBuilder`](./Common/IDataCriteriaBuilder.md)), [`IDataCriteria`](./DataGateway/IDataCriteria.md) |
| Capability marker | [`IDataHasSchema`](./Common/IDataHasSchema.md) (table infos whose engine has a schema namespace) |
| Optional SQL/PDO markers | [`IDbConnection`](./IDbConnection.md) (raw `PDO` handle), [`IDbCommand`](./IDbCommand.md) (statement text and lifecycle), [`IDbMetaData`](./Common/IDbMetaData.md) (identifier quoting), [`IDbCommandBuilder`](./Common/IDbCommandBuilder.md) (SQL-string composition), [`IDbColumn`](./Common/IDbColumn.md) (PDO `PARAM_*` token) |

Non-SQL drivers must **not** implement the `IDb*` markers; code that needs them tests with `instanceof` and falls back when absent.

## Constants

`PARAM_NULL = 0`, `PARAM_INT = 1`, `PARAM_STR = 2`, `PARAM_LOB = 3`, `PARAM_BOOL = 5` — parameter-type tokens for `IDataCommand::bindValue()`/`bindParameter()`. The interface defaults equal the PDO integers; `TDbConnection` redeclares them with `PDO::PARAM_*`, and a non-SQL driver may override them with its own tokens. Reference them on the instance (`$conn::PARAM_INT`) so the runtime class's value is used.

## Interface Methods

| Method | Description |
|--------|-------------|
| `getDriverName()` | Returns the driver name (e.g. `'mysql'`, `'pgsql'`, `'sqlite'`). |
| `getActive()` | Returns whether the connection is currently open. |
| `setActive($value)` | Opens (`true`) or closes (`false`) the connection. |
| `createCommand($query)` | Creates an [`IDataCommand`](./IDataCommand.md) for the query (a SQL string for SQL connections). |
| `beginTransaction()` | Starts a transaction and returns a **new** [`IDataTransaction`](./IDataTransaction.md); throws if one is already active. |
| `getCurrentTransaction()` | Returns the active transaction, or `null` once it has ended or if none was begun. |
| `getLastTransaction(): ?IDataTransaction` | Returns the transaction most recently begun, active or not; `null` if `beginTransaction()` was never called. |
| `commit(): ?bool` | Commits the active transaction without needing its object: `true` on commit, `false` (no-op) when none is active, `null` when the connection is inactive. |
| `rollback(): ?bool` | As `commit()`, for rollback. |
| `getLastInsertID($sequenceName = '')` | Returns the last insert ID (or sequence value). The sequence name is required for PostgreSQL, IBM DB2, Oracle, and Firebird. |
| `getDbMetaData()` | Returns the [`IDataMetaData`](./Common/IDataMetaData.md) schema-introspection helper of the connection. |
| `getConnectionString()` | Returns the DSN (PDO DSN for SQL; a driver-defined descriptor or `''` otherwise). |
| `quoteString($str)` | Quotes a string value for safe embedding in SQL (non-SQL drivers return it unchanged). |
| `getColumnCase()` / `setColumnCase($value)` | Column-name case mode, a [`TDbColumnCaseMode`](./TDbColumnCaseMode.md) value (`PDO::ATTR_CASE` for SQL). |
| `getAttribute($name)` / `setAttribute($name, $value)` | Driver connection attribute (a PDO attribute constant for SQL; non-SQL drivers may return `null` / no-op). |

The last block (`getConnectionString()` through `setAttribute()`) is SQL/PDO-oriented: SQL drivers implement it fully, and non-SQL drivers provide no-op stubs (`null`, `''`, or a sensible default).

`beginTransaction()` supersedes any earlier token, so a held token is no longer the connection's current transaction. The commit/rollback convenience methods exist for callers that do not hold the token; both raise the token's `OnCommit`/`OnRollback` events in `TDbConnection`.

## See Also

- [`IDbConnection`](./IDbConnection.md) — extends this interface with `getPdoInstance()` for PDO-specific access
- [`IDataCommand`](./IDataCommand.md), [`IDataReader`](./IDataReader.md), [`IDataTransaction`](./IDataTransaction.md) — the rest of the required contract
- [`TDbConnection`](./TDbConnection.md) — SQL/PDO implementation
- [`TDbDriverCapabilities`](./TDbDriverCapabilities.md) — per-driver capability lookups, including the `fxDataGetMetaDataClass` hook
- [`ADR-001`](./ADR-001-data-subsystem-abstraction.md) — design record for completing the abstraction
