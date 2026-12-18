# Data/DataGateway/SUMMARY.md

Stateless Table Gateway: a thin interface to one table or view with no identity tracking, running on any `IDataConnection`.

## Classes

- **[`TTableGateway`](TTableGateway.md)** — The gateway; `new TTableGateway($tableOrTableInfo, $connection)`; finders `find()`, `findAll()`, `findByPk()`, `findAllByPks()`, `findBySql()`, `findAllBySql()`, `count()`; mutators `insert()`, `insertOrIgnore()`, `upsert()`, `update()`, `deleteAll()`, `deleteByPk()`; `getTableExists()`; dynamic finders; events `OnCreateCommand`, `OnExecuteCommand`.

- **`TDataGatewayCommand`** — Builds commands with the table's command builder, raises the events, executes, returns results.

- **`IDataCriteria`** — Driver-agnostic criteria contract (parameters, ordering, limit, offset, select).

- **`TSqlCriteria`** — SQL criteria; properties `Condition`, `Parameters`, `OrdersBy`, `Limit`, `Offset`, `Select`.

- **`TDataGatewayEventParameter`** — `OnCreateCommand` parameter (`Command`, `Criteria`).

- **`TDataGatewayResultEventParameter`** — `OnExecuteCommand` parameter (`Command`, replaceable `Result`).
