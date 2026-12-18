# Data/DataGateway/TDataGatewayCommand

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`TDataGatewayCommand`**

## Class Info
**Location:** `framework/Data/DataGateway/TDataGatewayCommand.php`
**Namespace:** `Prado\Data\DataGateway`
**Extends:** [`TComponent`](../../TComponent.md)

## Overview
`TDataGatewayCommand` is the command builder and executor behind [`TTableGateway`](./TTableGateway.md); `TActiveRecordGateway` uses it the same way. It owns one table's command builder (`new TDataGatewayCommand($builder)`, normally a [`TDbCommandBuilder`](../Common/TDbCommandBuilder.md) subclass; accessors `getBuilder()`, `getTableInfo()`, `getDbConnection()`), asks it for an [`IDataCommand`](../IDataCommand.md), raises the events, executes, and returns the result. The gateway attaches to this object's two events and re-raises them.

## Operations

| Method | Result | Events raised |
|--------|--------|---------------|
| `find($criteria)` / `findAll($criteria)` | row / `TDbDataReader` | `OnCreateCommand` (not when `$criteria` is `null`), `OnExecuteCommand` |
| `findByPk($keys)` | `?array` (`null` for `null` keys) | both |
| `findAllByPk($keys)` | `TDbDataReader` | both |
| `findAllByIndex($criteria, $fields, $values)` | `TDbDataReader` | both |
| `findBySql($criteria)` / `findAllBySql($criteria)` | row / `TDbDataReader` | both |
| `count($criteria)` | `int` | none when `$criteria` is `null`; otherwise both |
| `insert($data)` | last insert ID, `true`, or `false` | both |
| `insertOrIgnore($data)` / `upsert($data, $updateData, $conflictColumns)` | as `insert()` | both (@since 4.3.3) |
| `update($data, $criteria)` / `updateByPk($data, $keys)` | `int` rows | both |
| `deleteByPk($keys)` | `int` rows; `0` for `null`/empty keys | both |
| `delete($criteria)` | `int` rows | both |
| `getLastInsertID()` | `mixed` from the builder, `null` if none | none |

`OnCreateCommand` carries a [`TDataGatewayEventParameter`](./TDataGatewayEventParameter.md) (command and criteria; for inserts the criteria is `new TSqlCriteria(null, $data)`). Handlers must not change the command or criteria. `OnExecuteCommand` carries a [`TDataGatewayResultEventParameter`](./TDataGatewayResultEventParameter.md); `onExecuteCommand()` returns the (possibly replaced) `Result`, which the operation then returns. Both event methods are public.

`insert()`, `insertOrIgnore()`, and `upsert()` call `prepareCommand($command)` before executing; it calls `prepare()` only when the command is an [`IDbCommand`](../IDbCommand.md), so a non-SQL driver's `IDataCommand` is left alone (@since 4.3.3).

`findBySql()`/`findAllBySql()` take the SQL from the criteria's `Condition`, apply `OrdersBy` through `applyOrdering()` and `Limit`/`Offset` (when `>= 0`) through `applyLimitOffset()`, create the command with `createCommand()`, and bind the parameters.

## Primary-Key and Index Handling

`findAllByPk()` and `deleteByPk()` pass the table's primary-key columns and the values to the builder's `createIndexCriteria()`; `findByPk()` and `updateByPk()` use `createPrimaryKeyCriteria()`. `normalizeCompositeKeyValues(array $primary, array $values)` (protected, @since 4.3.3) validates the values first: no primary key gives `dbtablegateway_no_primary_key_found`, no values `dbtablegateway_missing_pk_values`, and a composite-key tuple of the wrong length `dbtablegateway_pk_value_count_mismatch`; a single composite tuple is wrapped into a list. The condition itself is `t.a IN (...)` for one column, an `OR` of `AND`-joined equalities for several (the row-value `IN` is not used because MySQL cannot index it in `DELETE`/`UPDATE` and SQL Server and DB2 reject it), and `1=0` for no values ([`TDbCommandBuilder::getIndexCondition()`](../Common/TDbCommandBuilder.md#index-condition-since-440)).

Deprecated since 4.3.3 in favor of the portable `IDataCriteriaBuilder` methods: `getIndexKeyCondition()`, `getCompositeKeyCondition()`, `quoteTuple()`, `getPrimaryKeyCondition()`.

## Dynamic Finder Support

`createCriteriaFromString($method, $condition, $args)` (used by `TTableGateway::__call()`) returns a [`TSqlCriteria`](./TSqlCriteria.md) of `Column = ?` terms joined by the parsed `AND`/`OR` operators. `extractMatchingConditions()` and the recursive `parseMatchingConditions()` (@since 4.3.3) match the lower-cased text against the table's column names, longest name first, and require column names joined by `and`, `or`, `_and_`, or `_or_`. A condition that does not parse fully throws `dbtablegateway_mismatch_column_name`; too few arguments throw `dbtablegateway_mismatch_args_exception`.

## Change Log

- 4.3.3 — Composite-key lookups use an `OR` of `AND`-joined equalities in place of a row-value `IN`; `createIndexCriteria()` gives `1=0` for no values.
- 4.3.3 — Dynamic-finder conditions must be column names joined by And/Or; unmatched text used to be ignored.
- 4.3.3 — `insert()`, `insertOrIgnore()`, and `upsert()` call `prepare()` only on an `IDbCommand`.
- 4.3.3 — `delete()` raises `OnExecuteCommand` as the other commands do.

## See Also

- [TTableGateway](./TTableGateway.md) - Table gateway
- [TDataGatewayEventParameter](./TDataGatewayEventParameter.md), [TDataGatewayResultEventParameter](./TDataGatewayResultEventParameter.md) - Event parameters
- [TSqlCriteria](./TSqlCriteria.md), [IDataCriteria](./IDataCriteria.md) - Query criteria
- [IDataCriteriaBuilder](../Common/IDataCriteriaBuilder.md) - Builder contract used here
