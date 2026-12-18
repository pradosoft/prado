# Data/IDbCommand

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`IDbCommand`**

## Interface Info
**Location:** `framework/Data/IDbCommand.php`
**Namespace:** `Prado\Data`
**Extends:** [`IDataCommand`](./IDataCommand.md)
**Since:** 4.3.3

## Overview

`IDbCommand` is the optional SQL/PDO discovery marker for commands. It mirrors the [`IDataConnection`](./IDataConnection.md) / [`IDbConnection`](./IDbConnection.md) pattern: everything driver-agnostic stays on [`IDataCommand`](./IDataCommand.md), and `IDbCommand` adds the statement-text and statement-lifecycle surface that a non-SQL store (document store, key-value store) has no analog for. It is implemented by [`TDbCommand`](./TDbCommand.md) and, through it, by every driver command subclass (for example `TOracleDbCommand`).

Non-SQL drivers must **not** implement it. Code that compiles or inspects SQL tests for it with `instanceof` and skips the step otherwise; [`TDataGatewayCommand`](./DataGateway/TDataGatewayCommand.md) does exactly this before it executes an insert, `insertOrIgnore()`, or `upsert()` (`$command instanceof IDbCommand` then `prepare()`).

## Interface Methods

| Method | Description |
|--------|-------------|
| `getText()` | Returns the SQL statement text. |
| `setText($value)` | Sets the SQL statement text; discards any prepared statement so the next execution re-prepares. |
| `prepare()` | Compiles the statement. Optional, because binding a parameter prepares implicitly; call it when the same statement is executed repeatedly. |
| `cancel()` | Discards the prepared statement and releases its resources; the next `execute()`/`query()` re-prepares. |

All other methods (`getConnection()`, `execute()`, `query()`, `queryRow()`, `queryScalar()`, `queryColumn()`, `queryAll()`, `getColumnTypeFromValue()`, `bindValue()`, `bindParameter()`) are inherited from [`IDataCommand`](./IDataCommand.md).

## See Also

- [`IDataCommand`](./IDataCommand.md) — parent interface; depend on it for driver-agnostic code
- [`TDbCommand`](./TDbCommand.md) — SQL/PDO implementation
- [`IDbConnection`](./IDbConnection.md) — the connection-side discovery marker
