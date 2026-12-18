# Data/DataGateway/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../INDEX.md) / [Data](../INDEX.md) / **`DataGateway`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Directory |

## Purpose

Stateless Table Gateway pattern. A thin, object-based interface to a single table or view without identity tracking or object state. It runs on any [`IDataConnection`](../IDataConnection.md): the gateway talks to the command builder of the connection's metadata handler, so SQL drivers and non-SQL drivers that supply builders share it. Long-form guide: [MANUAL_FOR_DATAGATEWAY](./MANUAL_FOR_DATAGATEWAY.md).

## Classes

- **[`TTableGateway`](./TTableGateway.md)** — The gateway. `new TTableGateway($tableNameOrTableInfo, $connection)`. Finders: `find()`, `findAll()`, `findByPk()`, `findAllByPks()`, `findBySql()`, `findAllBySql()`, `count()`; mutators: `insert()`, `insertOrIgnore()`, `upsert()`, `update()`, `deleteAll()`, `deleteByPk()`; `getTableExists()`; dynamic `findBy…`/`findAllBy…`/`deleteBy…` finders. Multi-row results return a [`TDbDataReader`](../TDbDataReader.md). Events `OnCreateCommand`, `OnExecuteCommand`.

- **[`TDataGatewayCommand`](./TDataGatewayCommand.md)** — Builds the command with the table's command builder, raises the two events, executes, and returns the result. Also used by `TActiveRecordGateway`.

- **[`IDataCriteria`](./IDataCriteria.md)** (@since 4.4.0) — Driver-agnostic criteria contract: `getParameters()`, `getOrdersBy()`, `getLimit()`, `getOffset()`, `getSelect()`. `TTableGateway` accepts any implementation.

- **[`TSqlCriteria`](./TSqlCriteria.md)** — SQL criteria (`IDataCriteria`). `Condition`, `Parameters`, `OrdersBy`, `Limit`, `Offset`, `Select`; shorthand `new TSqlCriteria('name = :n', [':n' => $v])`; parses a trailing `ORDER BY`/`LIMIT`/`OFFSET` out of the condition.

- **[`TDataGatewayEventParameter`](./TDataGatewayEventParameter.md)** — `OnCreateCommand` parameter: `Command` (an `IDataCommand`) and `Criteria`.

- **[`TDataGatewayResultEventParameter`](./TDataGatewayResultEventParameter.md)** — `OnExecuteCommand` parameter: `Command` and a replaceable `Result`.

## Usage Pattern

```php
$conn = new TDbConnection('pgsql:host=localhost;dbname=mydb', 'user', 'pass');
$gateway = new TTableGateway('users', $conn);

$criteria = new TSqlCriteria('active = :a', [':a' => 1]);
$criteria->OrdersBy['created_at'] = 'desc';
$criteria->Limit = 20;
$rows = $gateway->findAll($criteria)->readAll();

$newId = $gateway->insert(['name' => 'Alice', 'email' => 'alice@example.com']);
$gateway->update(['active' => 0], 'id = ?', $newId);
$gateway->deleteByPk($newId);
```

## Patterns & Gotchas

- **Stateless** — no row data is kept; prefer [`TActiveRecord`](../ActiveRecord/TActiveRecord.md) ([ActiveRecord](../ActiveRecord/INDEX.md)) for identity or lazy relations.
- **Parameterize** — never interpolate user input into a `Condition`.
- **There is no `findCount()`, `delete()`, or `updateByPk()` on `TTableGateway`**; use `count()`, `deleteAll()`, and `update()`/`TDataGatewayCommand::updateByPk()`.
- **`OnCreateCommand` hook** — logging, tenant scoping, debugging; attach before the first call. Not every operation raises both events; see [`TDataGatewayCommand`](./TDataGatewayCommand.md#operations).
- `findByPk` / `deleteByPk` take a scalar for a single-column key or values in key-column order (an array) for a composite key.
- Dynamic finders reject a condition that is not column names joined by And/Or.
