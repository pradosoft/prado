# Data/SUMMARY.md

Database access layer providing PDO wrapper plus two complementary data-access patterns: raw commands and a stateless table gateway. The Active Record ORM is the `pradosoft/prado-activerecord` package; the SqlMap data mapper is the `pradosoft/prado-sqlmap` package.

## Classes

- **`TDbConnection`** — PDO wrapper; properties: `ConnectionString`, `Username`, `Password`, `Charset`, `Attributes`; methods: `open()`, `close()`, `createCommand($sql)`, `beginTransaction()`, `quoteTableName()`, `quoteColumnName()`.

- **`TDbCommand`** — Wraps prepared PDO statement; methods: `execute()`, `query()`, `queryRow()`, `queryColumn()`, `queryScalar()`, `bindParameter()`, `bindValue()`.

- **`TDbDataReader`** — Iterator over PDO result set; methods: `read()`, `readAll()`, `nextResult()`; implements `Iterator` and `Countable`.

- **`TDbTransaction`** — Transaction wrapper; methods: `commit()`, `rollBack()`; property: `Active`; events: `OnCommit`, `OnRollback` (after the database commits or rolls back).

- **`TDataSourceConfig`** — Configuration holder for connection pooling and datasource settings.

- **`TDbColumnCaseMode`** — Enum: `Preserved`, `LowerCase`, `UpperCase`.

- **`TDbNullConversionMode`** — Enum: `Preserved`, `EmptyStringToNull`, `NullToEmptyString`.
- **`TDbSqliteJournalMode`** — Enum of the SQLite journal modes: `Wal`, `Delete`, `Truncate`, `Persist`, `Memory`. 4.4.0.
