# Data/SUMMARY.md

Database access layer: a driver-agnostic interface layer (`IData*`, with `IDb*` SQL/PDO markers) over a PDO implementation, per-driver knowledge in [`TDbDriverCapabilities`](TDbDriverCapabilities.md), and three patterns on top (table gateway, Active Record, SqlMap).

## Classes

- **`IDataConnection`**, **`IDbConnection`**, **`IDataCommand`**, **[`IDbCommand`](IDbCommand.md)**, **`IDataReader`**, **`IDataTransaction`** — the interfaces drivers implement; `IDb*` are SQL/PDO-only discovery markers (@since 4.3.3).

- **`TDbConnection`** — PDO wrapper; `ConnectionString`, `Username`, `Password`, `Charset`, `Socket`, `Active`, `TransactionClass`; `createCommand()`, `beginTransaction()`, `commit()`, `rollback()`.

- **`TDbCommand`** — prepared-lazily SQL statement; `bindValue()`, `bindParameter()`, `execute()`, `query()`, `queryRow()`, `queryScalar()`, `queryColumn()`, `queryAll()`.

- **`TDbDataReader`** — forward-only result reader; `read()`, `readAll()`, `nextResult()`.

- **[`TDataTransaction`](TDataTransaction.md)**, **`TDbTransaction`** — transaction token; `commit()`, `rollback()`, `Active`; events `OnCommit`, `OnRollback`.

- **`TDbDriverCapabilities`** — static per-driver capabilities: charset, socket DSN, post-connect setup, command and metadata class lookup.

- **`TDbDriver`**, **`TDataCharset`**, **`TDbColumnCaseMode`**, **`TDbNullConversionMode`** — enumerations.

- **`TDataSourceConfig`**, **`TDbPropertiesTrait`** — shared-connection configuration module and connection-owning trait.

## Subdirectories

`DataGateway/` (table gateway, criteria), `ActiveRecord/` (ORM), `SqlMap/` (XML SQL mapping), `Common/` (metadata, command builders, drivers).
