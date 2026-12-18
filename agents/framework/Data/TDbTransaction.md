# Data/TDbTransaction

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbTransaction`**

## Class Info
**Location:** `framework/Data/TDbTransaction.php`
**Namespace:** `Prado\Data`
**Extends:** [`TDataTransaction`](./TDataTransaction.md)
**Implements:** [`IDataTransaction`](./IDataTransaction.md) (through the parent)

## Overview
`TDbTransaction` is the SQL/PDO transaction token created by [`TDbConnection::beginTransaction()`](./TDbConnection.md). All commit and rollback work is delegated to the connection, which holds the PDO handle; the driver-agnostic behavior (`getConnection()`, `getActive()`, `commit()`, `rollback()`, and the `OnCommit`/`OnRollback` events) lives in the parent [`TDataTransaction`](./TDataTransaction.md). The subclass adds only `endOnClose()`, which reads the PDO transaction state when the connection closes.

## Key Methods

```php
$transaction->commit();    // delegates to TDbConnection::commit(), then OnCommit is raised
$transaction->rollback();  // delegates to TDbConnection::rollback(), then OnRollback is raised
$transaction->getActive(); // true until the transaction ends
```

`endOnClose(): bool` (@since 4.3.3) is called by `TDbConnection::close()` before it drops the PDO instance. When `PDO::inTransaction()` reports the database still holds the transaction, it rolls it back (a rollback that fails is left to the server, which discards a closing connection's uncommitted work) and returns `true`; the connection then raises `OnRollback` after it has closed. It returns `false` when the transaction was already inactive or its outcome is unknown. The token is inactive afterwards in every case.

## Usage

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

## Events (@since 4.3.3)

| Event | Raised | Sender | Parameter |
|-------|--------|--------|-----------|
| `OnCommit` | after `PDO::commit()` succeeds | the transaction, inactive | `null` |
| `OnRollback` | after `PDO::rollBack()` succeeds, or after the connection closes with the transaction still held by the database | the transaction, inactive | `null` |

Deferring work until the commit:

```php
$transaction = $connection->getCurrentTransaction();
if ($transaction === null) {
    $this->announce($change);
} else {
    $transaction->attachEventHandler('OnCommit', fn ($sender, $param) => $this->announce($change));
}
```

- **Failed commit or rollback** → no event. A `PDOException` leaves a failed commit's transaction active so it can still be rolled back; a `false` return from PDO makes the transaction inactive without an event. A rollback that throws because the database no longer holds the transaction deactivates the token first (its outcome is unknown), so a new transaction can begin.
- **Handler state** → the transaction is inactive and `TDbConnection::getCurrentTransaction()` returns `null`. A handler may begin a new transaction on the connection.
- **Once** → a transaction ends once, so its handlers run at most once. Each `beginTransaction()` returns a new transaction without handlers.
- **Handler exception** → propagates out of `commit()`/`rollback()`; later handlers do not run. The database work is already committed or rolled back, and the transaction stays inactive. A `catch` block that rolls back checks `getActive()` first, or its `rollback()` throws `dbtransaction_transaction_inactive` and hides the handler exception.
- **Nesting** → not supported. `TDbConnection` holds one transaction; a second `beginTransaction()` while one is active throws `TDbException` `dbconnection_active_transaction`. The events belong to the outermost transaction.
- **Connection close** → `TDbConnection::close()` (`Active = false`) calls `endOnClose()` before it drops the PDO instance; `OnRollback` is raised after the connection closes, so a handler sees an inactive connection. This covers a commit that threw and was then abandoned. A transaction the connection began and saw end raises exactly one of `OnCommit` and `OnRollback`.
- **No events** → for a transaction begun, committed, or rolled back on `getPdoInstance()` directly, a transaction the server ends implicitly (MySQL DDL), and a transaction still open when the script ends. A close after such an end raises nothing either: `inTransaction()` is false and the outcome is unknown, so the transaction only goes inactive.
- **No handlers** → behavior is unchanged.
- **Not on `IDataTransaction`** → the interface does not declare the events, so other implementers stay valid.

## See Also

- [TDataTransaction](./TDataTransaction.md) - Driver-agnostic parent class
- [IDataTransaction](./IDataTransaction.md) - Interface this class implements
- [TDbConnection](./TDbConnection.md) - Database connection; `TransactionClass` selects the token class
