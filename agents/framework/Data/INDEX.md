# Data/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../INDEX.md) / **`Data`**

| Directory | Purpose |
|---|---|
| [ActiveRecord/](ActiveRecord/INDEX.md) | Stateful ORM |
| [Common/](Common/INDEX.md) | Metadata, command builders, per-driver implementations |
| [DataGateway/](DataGateway/INDEX.md) | Stateless table gateway and criteria |
| [SqlMap/](SqlMap/INDEX.md) | XML-based SQL mapping (iBATIS-style) |

## Purpose

The database access layer. A driver-agnostic interface layer (`IData*`) sits over a PDO implementation (`TDb*`), with per-driver knowledge centralized in [`TDbDriverCapabilities`](TDbDriverCapabilities.md). Three data-access patterns are built on it: raw commands, the stateless [table gateway](DataGateway/INDEX.md), the stateful [Active Record](ActiveRecord/INDEX.md) ORM, and [SqlMap](SqlMap/INDEX.md) XML mapping. Design rationale: [ADR-001](ADR-001-data-subsystem-abstraction.md).

## Interface Layer (@since 4.3.3)

Code that must work with any store depends on these. A third-party driver (for example prado-mongodb) implements the required set; the `IDb*` markers are for SQL/PDO drivers only. The full roadmap is on [`IDataConnection`](IDataConnection.md).

| Interface | Role | SQL/PDO implementation |
|---|---|---|
| [`IDataConnection`](IDataConnection.md) | Connection: `createCommand()`, `beginTransaction()`, `commit()`/`rollback()`, `getLastInsertID()`, `getDbMetaData()`, DSN, quoting, attributes | [`TDbConnection`](TDbConnection.md) |
| [`IDbConnection`](IDbConnection.md) | Marker: adds `getPdoInstance()` | `TDbConnection` |
| [`IDataCommand`](IDataCommand.md) | `execute()`, `query()`, `queryRow()`/`queryScalar()`/`queryColumn()`/`queryAll()`, `bindValue()`/`bindParameter()` | [`TDbCommand`](TDbCommand.md) |
| [`IDbCommand`](IDbCommand.md) | Marker: `getText()`/`setText()`, `prepare()`/`cancel()` | `TDbCommand` |
| [`IDataReader`](IDataReader.md) | Forward-only rows (`Iterator`) | [`TDbDataReader`](TDbDataReader.md) |
| [`IDataTransaction`](IDataTransaction.md) | Transaction token: `commit()`, `rollback()`, `getActive()` | [`TDataTransaction`](TDataTransaction.md), subclass [`TDbTransaction`](TDbTransaction.md) |
| [`IDataCriteria`](DataGateway/IDataCriteria.md) | Portable query criteria | [`TSqlCriteria`](DataGateway/TSqlCriteria.md) |

Metadata, table-info, column, and command-builder interfaces (`IDataMetaData`, `IDataTableInfo`, `IDataColumn`, `IDataCommandBuilder`, `IDataCriteriaBuilder`, ...) are listed in [Common/](Common/INDEX.md).

## Connection, Command, Reader, Transaction

- **[`TDbConnection`](TDbConnection.md)** — owns the `PDO`. Properties `ConnectionString`, `Username`, `Password`, `Charset`, `Socket`, `Active`, `Attributes`, `ColumnCase`, `NullConversion`, `TransactionClass`, `AutoCommit`. `createCommand()` selects the command class per driver; `beginTransaction()` / `commit()` / `rollback()`; charset, post-connect setup, and Unix socket handling come from the capabilities class.
- **[`TDbCommand`](TDbCommand.md)** — one SQL statement, prepared lazily; `bindValue()`, `bindParameter()`, `execute()`, `query()`, `queryRow()`, `queryScalar()`, `queryColumn()`, `queryAll()`.
- **[`TDbDataReader`](TDbDataReader.md)** — forward-only reader; `read()`, `readAll()`, `readColumn()`, `readObject()`, `nextResult()`; may be iterated once.
- **[`TDataTransaction`](TDataTransaction.md)** / **[`TDbTransaction`](TDbTransaction.md)** — transaction token created per `beginTransaction()`; delegates to the connection; events `OnCommit`, `OnRollback`.
- **[`TDbDriverCapabilities`](TDbDriverCapabilities.md)** — static per-driver lookups: charset resolution and SQL, socket DSN rewriting, post-connect attributes/SQL, firebird transaction flushes, command class, metadata class (with the `fxDataGetMetaDataClass` hook).
- **[`TDbDriver`](TDbDriver.md)** — enumeration of PDO driver names (`DRIVER_MYSQL`, `DRIVER_PGSQL`, `DRIVER_SQLITE`, ...) and the legacy `EXTENSION_MYSQLI`/`EXTENSION_MSSQL` aliases.
- **[`TDataCharset`](TDataCharset.md)** — enumeration of IANA charset names for `Charset`.
- **[`TDbColumnCaseMode`](TDbColumnCaseMode.md)**, **[`TDbNullConversionMode`](TDbNullConversionMode.md)** — enumerations for `ColumnCase` and `NullConversion`.
- **[`TDataSourceConfig`](TDataSourceConfig.md)** — application module that builds a shared connection from a `<database>` element.
- **[`TDbPropertiesTrait`](TDbPropertiesTrait.md)** — for classes that own a connection: `ConnectionID`, lazy `DbConnection`, SQLite auto-creation, cached `getTableGateway()`.

## Subdirectories

- **[`DataGateway/`](DataGateway/INDEX.md)** — [`TTableGateway`](DataGateway/TTableGateway.md) (stateless access to one table), [`TDataGatewayCommand`](DataGateway/TDataGatewayCommand.md), [`TSqlCriteria`](DataGateway/TSqlCriteria.md) / [`IDataCriteria`](DataGateway/IDataCriteria.md), event parameters.
- **[`ActiveRecord/`](ActiveRecord/INDEX.md)** — stateful ORM. [`TActiveRecord`](ActiveRecord/TActiveRecord.md) is the base class (see its doc for the table-mapping constants and finders), with [`TActiveRecordManager`](ActiveRecord/TActiveRecordManager.md) and [`TActiveRecordGateway`](ActiveRecord/TActiveRecordGateway.md); relations, scaffolding, exceptions in subfolders.
- **[`SqlMap/`](SqlMap/INDEX.md)** — [`TSqlMapManager`](SqlMap/TSqlMapManager.md), [`TSqlMapGateway`](SqlMap/TSqlMapGateway.md) facade (`queryForObject()`, `queryForList()`, `insert()`, ...), configuration, data mapper, statements.
- **[`Common/`](Common/INDEX.md)** — [`TDbMetaData`](Common/TDbMetaData.md) (factory `getInstance($conn)`), [`TDbCommandBuilder`](Common/TDbCommandBuilder.md), [`TDbTableInfo`](Common/TDbTableInfo.md), [`TDbTableColumn`](Common/TDbTableColumn.md), and one subfolder per driver (Firebird, Ibm, Mysql, Oracle, Pgsql, SqlSrv, Sqlite).

## Patterns & Conventions

- **Always bind parameters**; never interpolate user input into SQL.
- **Type-hint `IDataConnection`** (and the other `IData*` interfaces) in reusable code; use `instanceof IDbConnection` / `IDbCommand` before PDO-specific calls.
- **Choose the pattern**: [`TActiveRecord`](ActiveRecord/TActiveRecord.md) for stateful ORM, [`TTableGateway`](DataGateway/TTableGateway.md) for stateless access, SqlMap when SQL lives in external XML, raw `TDbCommand` otherwise.
- **Driver branching belongs in `TDbDriverCapabilities`**, not in callers.
- **DSN format**: standard PDO DSN, e.g. `mysql:host=localhost;dbname=mydb`.
- **One transaction per connection**; nesting is not supported.
- [`TSqlCriteria`](DataGateway/TSqlCriteria.md) is the standard way to pass condition, ordering, and paging to gateway methods.
