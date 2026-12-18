# Data/IDataTransaction

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`IDataTransaction`**

## Interface Info
**Location:** `framework/Data/IDataTransaction.php`
**Namespace:** `Prado\Data`
**Since:** 4.3.3

## Overview
`IDataTransaction` defines the interface for a data-store transaction token. [`TDataTransaction`](./TDataTransaction.md) is the driver-agnostic implementation, and [`TDbTransaction`](./TDbTransaction.md) is its SQL/PDO subclass. The token delegates the real work to its connection: [`IDataConnection::commit()`](./IDataConnection.md) and `rollback()` perform it and deactivate the token.

## Interface Methods

| Method | Description |
|--------|-------------|
| `getConnection()` | Returns the [`IDataConnection`](./IDataConnection.md) this transaction belongs to. |
| `getActive()` | Returns `true` if the transaction is currently open. |
| `commit()` | Commits the transaction. The transaction becomes inactive; call `IDataConnection::beginTransaction()` to start another work unit. |
| `rollback()` | Rolls back (aborts) the transaction. The transaction becomes inactive; call `IDataConnection::beginTransaction()` to start another work unit. |

`TDataTransaction` (and so `TDbTransaction`) raises `OnCommit` and `OnRollback`; the interface does not declare them, so other implementations need not provide them. The interface declares no `beginTransaction()`: its docblocks mention reusing a completed token, but no shipped class implements it, and `TDataTransaction` only offers a protected `activate()` for subclasses.

## See Also

- [IDataConnection](./IDataConnection.md) - Connection interface
- [TDataTransaction](./TDataTransaction.md) - Driver-agnostic implementation
- [TDbTransaction](./TDbTransaction.md) - SQL/PDO implementation
