# Data/TDataTransaction

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDataTransaction`**

## Class Info
**Location:** `framework/Data/TDataTransaction.php`
**Namespace:** `Prado\Data`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** [`IDataTransaction`](./IDataTransaction.md)
**Since:** 4.3.3

## Overview

`TDataTransaction` is the driver-agnostic transaction token. It holds no database handle and no SQL/PDO dependency: [`commit()`](#methods) and [`rollback()`](#methods) delegate to the owning [`IDataConnection`](./IDataConnection.md) (`commit()` / `rollback()` on the connection), which owns the real transaction handle, performs the work, deactivates the token, and then raises the token's events. Any `IDataConnection` implementation (for example a plugin for a non-SQL store) can reuse the class unchanged. [`TDbTransaction`](./TDbTransaction.md) is the SQL/PDO subclass kept for backward compatibility; [`TDbConnection`](./TDbConnection.md) creates it by default (`TransactionClass`).

A connection creates one token per `beginTransaction()` call. The token is active from construction until the connection commits or rolls back; a token never becomes active again, and each `beginTransaction()` returns a new token without handlers.

```php
$transaction = $connection->beginTransaction();
try {
    $connection->createCommand($sql1)->execute();
    $connection->createCommand($sql2)->execute();
    $transaction->commit();
} catch (Exception $e) {
    if ($transaction->getActive()) {
        $transaction->rollback();
    }
    throw $e;
}
```

## Methods

| Method | Description |
|--------|-------------|
| `__construct(IDataConnection $connection)` | Binds the token to its connection and marks it active. Called by the connection's `beginTransaction()`. |
| `getConnection()` | The owning [`IDataConnection`](./IDataConnection.md). |
| `getActive()` | `true` from construction until the transaction ends. |
| `commit()` | Asserts the token and its connection are active, then calls `$connection->commit()`. |
| `rollback()` | Asserts the token and its connection are active, then calls `$connection->rollback()`. |
| `deactivate()` | Public. Marks the token inactive; the connection calls it after the underlying commit or rollback succeeds (or when the database no longer holds the transaction). Application code does not call it. |
| `activate()` | Protected. Marks the token active again, for subclasses that support reuse. |
| `setConnection()` | Protected, fluent; called once by the constructor. |
| `assertActive()` | Protected; throws `TDbException` `dbtransaction_transaction_inactive` when the token or its connection is inactive. |

`commit()` and `rollback()` on an inactive token, or on a token whose connection is closed, throw `dbtransaction_transaction_inactive`. Method names are case-insensitive in PHP, so the legacy spelling `rollBack()` still resolves.

## Events (@since 4.3.3)

| Event | Raised | Sender | Parameter |
|-------|--------|--------|-----------|
| `OnCommit` (`onCommit()`) | by the connection after the commit succeeds | the token, already inactive | `null` |
| `OnRollback` (`onRollback()`) | by the connection after a rollback succeeds, or after the connection closes with the transaction still held by the database | the token, already inactive | `null` |

`onCommit()` and `onRollback()` are public so the connection (a different class) can raise them; application code attaches handlers instead of calling them. [`IDataTransaction`](./IDataTransaction.md) does not declare the events, so other implementations need not provide them. The full behavior contract (failed commit, handler exceptions, nesting, connection close, unobserved endings) is in [`TDbTransaction`](./TDbTransaction.md#events-since-440).

## Patterns & Gotchas

- **A token never commits by itself** — it only calls the connection. Code that holds a connection can call `$connection->commit()` / `rollback()` directly; both return `false` when no transaction is active and `null` when the connection is inactive.
- **A `catch` block that rolls back checks `getActive()` first**: a handler exception propagates after the database work is done, leaving the token inactive, and a second `rollback()` would throw and hide it.
- **Custom token class** — set `TDbConnection::TransactionClass`; it must extend `TDbTransaction` (not just `TDataTransaction`) for `TDbConnection`, because `beginTransaction()` throws `dbconnection_transaction_class_invalid` otherwise.

## See Also

- [`IDataTransaction`](./IDataTransaction.md) — interface this class implements
- [`TDbTransaction`](./TDbTransaction.md) — SQL/PDO subclass and the event contract
- [`IDataConnection`](./IDataConnection.md) / [`TDbConnection`](./TDbConnection.md) — connection side of `commit()`, `rollback()`, `getCurrentTransaction()`
