# Data/ActiveRecord/Scaffold/InputBuilder/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../../INDEX.md) / [Data](../../../INDEX.md) / [ActiveRecord](../../INDEX.md) / [Scaffold](../INDEX.md) / **`InputBuilder`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | ActiveRecord Scaffold Directory |

## Purpose

Driver-specific input control builders for the Active Record scaffold UI. Each class maps database column types to appropriate Prado form controls (text box, checkbox, date picker, etc.) for auto-generated CRUD edit views.

## Classes

- **[`IScaffoldInput`](./IScaffoldInput.md)** — Interface for scaffold input builders. Implemented by `TScaffoldInputBase` and all driver subclasses. Third-party drivers register a class name implementing this interface via the `fxActiveRecordScaffoldInputClass` event.

- **[`TScaffoldInputBase`](./TScaffoldInputBase.md)** — Base class implementing `IScaffoldInput`. Static factory `createInputBuilder($record)` raises `fxActiveRecordScaffoldInputClass` on the connection first (a returned class name wins), then selects the built-in driver subclass. Subclasses override `createControl()` and `getControlValue()`.

- **[`TScaffoldInputCommon`](./TScaffoldInputCommon.md)** — Shared logic used across all driver-specific builders: maps generic SQL types (`varchar`, `int`, `bool`, `date`, `text`, etc.) to Prado controls. Extended by each driver subclass.

- **[`TMysqlScaffoldInput`](./TMysqlScaffoldInput.md)** — MySQL-specific mappings: handles `enum`, `set`, `tinyint(1)` as checkbox, MySQL date/datetime/timestamp types.

- **[`TPgsqlScaffoldInput`](./TPgsqlScaffoldInput.md)** — PostgreSQL-specific: handles `boolean`, `serial`, `bytea`, array types, PostgreSQL `date`/`timestamp`.

- **[`TSqlSrvScaffoldInput`](./TSqlSrvScaffoldInput.md)** — SQL Server (`sqlsrv`, `dblib`, `mssql`): `bit` as check box, `text`, integer, float/money, `datetime`/`smalldatetime`. @since 4.3.3; replaces the removed `TMssqlScaffoldInput`.

- **[`TSqliteScaffoldInput`](./TSqliteScaffoldInput.md)** — SQLite-specific: handles SQLite's loose typing (`INTEGER`, `REAL`, `TEXT`, `BLOB`).

- **[`TIbmScaffoldInput`](./TIbmScaffoldInput.md)** — IBM DB2-specific: handles DB2 column type conventions (`INTEGER`, `BIGINT`, `DECIMAL`, `TIMESTAMP`, `DATE`, `TIME`, `CHAR`, `VARCHAR`).

- **[`TFirebirdScaffoldInput`](./TFirebirdScaffoldInput.md)** — Firebird/InterBase-specific column type mappings.

## Patterns & Gotchas

- The correct subclass is selected automatically by `TScaffoldInputBase::createInputBuilder($record)` based on the PDO driver name. The `fxActiveRecordScaffoldInputClass` event fires before that selection; the first handler returning a class name wins, and an unsupported driver with no handler throws `ar_invalid_database_driver`.
- Subclasses must override `createControl()` to build the input and `getControlValue()` to read back the submitted value.
- The primary input control must use the ID `IScaffoldInput::DEFAULT_ID` (`'scaffold_input'`); without it, no label is generated.
- Column metadata is provided as a `TDbTableColumn` (driver-specific subclass); check `getDbType()` for the raw SQL type string.
