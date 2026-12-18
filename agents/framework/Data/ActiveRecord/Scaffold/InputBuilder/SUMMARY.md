# Data/ActiveRecord/Scaffold/InputBuilder/SUMMARY.md

Driver-specific input control builders mapping database column types to Prado form controls for auto-generated CRUD edit views.

## Classes

- **`IScaffoldInput`** — Contract: `createScaffoldInput()`, `loadScaffoldInput()`; custom builders register through `fxActiveRecordScaffoldInputClass`.

- **`TScaffoldInputBase`** — Base class; factory `createInputBuilder($record)` (event first, then driver); subclasses override `createControl()`/`getControlValue()`.

- **`TScaffoldInputCommon`** — Shared logic mapping generic SQL types (`varchar`, `int`, `bool`, `date`, `text`) to Prado controls.

- **`TMysqlScaffoldInput`** — MySQL-specific: handles `enum`, `set`, `tinyint(1)` as checkbox, MySQL date types.

- **`TPgsqlScaffoldInput`** — PostgreSQL-specific: handles `boolean`, `serial`, `bytea`, array types.

- **`TSqlSrvScaffoldInput`** — SQL Server-specific: `sqlsrv`/`dblib`/`mssql`; handles `bit`, `text`, integer, float/money, `datetime` types (@since 4.3.3).

- **`TSqliteScaffoldInput`** — SQLite-specific: handles SQLite's affinity types (`INTEGER`, `REAL`, `TEXT`, `BLOB`).

- **`TIbmScaffoldInput`** — IBM DB2-specific: handles `INTEGER`, `BIGINT`, `DECIMAL`, `TIMESTAMP`, etc.

- **`TPgsqlScaffoldInput`**, **`TFirebirdScaffoldInput`** — PostgreSQL and Firebird/InterBase mappings.
