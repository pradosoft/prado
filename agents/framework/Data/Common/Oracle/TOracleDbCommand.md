# Data/Common/Oracle/TOracleDbCommand

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Oracle](./INDEX.md) / **`TOracleDbCommand`**

## Class Info
**Location:** `framework/Data/Common/Oracle/TOracleDbCommand.php`
**Namespace:** `Prado\Data\Common\Oracle`
**Extends:** [`TDbCommand`](../../TDbCommand.md)
**Since:** 4.3.3

## Overview

`TOracleDbCommand` is a `TDbCommand` specialization for Oracle (`pdo_oci`) connections. PHP 8.2 `pdo_oci` has a known bug: calling `PDOStatement::prepare()` or `PDOStatement::bindParam()` on an oci connection can trigger a process-level segfault. The workaround is to skip the prepared-statement path entirely and substitute bound values directly into the SQL text via `PDO::quote()` at execution time.

The command accumulates parameters bound via `bindParameter()` / `bindValue()` in an internal array, then `buildOciSql()` substitutes them at execution time before delegating to `PDO::query()` / `PDO::exec()`. `TDbConnection::createCommand()` returns an instance of this class automatically for `pdo_oci` connections, through `TDbDriverCapabilities::getCommandClass()`.

## How It Works

1. **Binding** — `bindValue()` and `bindParameter()` capture the value into `_ociParams` (keyed by `:name` or a 1-based position for `?` placeholders); no statement preparation happens.
2. **Substitution** — `buildOciSql()` returns null when no parameters were bound (the plain SQL path is used); otherwise it replaces placeholders left to right via `PDO::quote()`. Placeholders inside quoted literals and quoted identifiers are left unchanged, NULL values render as literal SQL `NULL`, and named placeholders match whole names so `:id` leaves `:id2` alone.
3. **Execution** — `execute()`, `query()`, `queryRow()`, and `queryScalar()` each run the substituted SQL directly through the PDO instance and wrap failures in `TDbException` (`dbcommand_execute_failed` / `dbcommand_query_failed`). `queryScalar()` also streams resource results via `stream_get_contents()`.

## Key Methods

```php
public function bindValue($name, $value, $dataType = null)
public function bindParameter($name, &$value, $dataType = null, $length = null)
public function execute()
public function query(): TDbDataReader
public function queryRow($fetchAssociative = true)
public function queryScalar()
public function cancel()
```

`cancel()` also resets the accumulated parameter bindings.

## Gotchas

- Values are quoted at execution time, so re-executing the same command re-uses the last captured values; `bindParameter()` captures the value at bind time and is not a live reference. The `$dataType` and `$length` arguments are ignored: every non-null value is quoted as a string.
- Serialization excludes `_ociParams` (`_getZappableSleepProps`) since bindings are always empty at the start of a new request.
- A command with no bound parameters takes the base-class path, so only commands with bindings bypass the prepared statement.

## See Also

- [`TOracleMetaData`](./TOracleMetaData.md) — Oracle schema introspection
- [`TOracleCommandBuilder`](./TOracleCommandBuilder.md) — Oracle query builder
- [`TDbCommand`](../../TDbCommand.md) — base command class
- [`TDbConnection`](../../TDbConnection.md) — creates this command for `pdo_oci`
