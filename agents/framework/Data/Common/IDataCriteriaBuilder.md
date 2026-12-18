# Data/Common/IDataCriteriaBuilder

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataCriteriaBuilder`**

## Interface Info
**Location:** `framework/Data/Common/IDataCriteriaBuilder.php`
**Namespace:** `Prado\Data\Common`
**Since:** 4.3.3

## Overview

`IDataCriteriaBuilder` defines the contract for building commands and criteria from a portable `IDataCriteria` (`Prado\Data\DataGateway`), so the DataGateway and relation batch-loading work the same over SQL and document drivers. [`IDataCommandBuilder`](./IDataCommandBuilder.md) extends this interface, so a driver's command builder implements these methods through it.

Each method consumes the portable fields of the criteria (conditions, parameters, ordering, limit/offset, select) plus the driver's own native predicate form — an SQL condition string for SQL builders, a filter document for document drivers.

## Interface Methods

| Method | Builds |
|--------|--------|
| `createFindCommandFromCriteria($criteria)` | a SELECT command |
| `createCountCommandFromCriteria($criteria)` | a COUNT command |
| `createUpdateCommandFromCriteria($data, $criteria)` | an UPDATE command for `$data` against rows matched by `$criteria` |
| `createDeleteCommandFromCriteria($criteria)` | a DELETE command for rows matched by `$criteria` |
| `createPrimaryKeyCriteria($keyValues)` | a criteria matching primary-key values — a scalar or single-element array for a single PK; an associative `column => value` row or a list of such rows for a composite PK |
| `createIndexCriteria($fields, $values)` | a criteria matching index-value tuples — SQL drivers emit an `IN` list for one column and an `OR` of `AND`-joined equalities for several; document drivers emit a `$in` filter |
| `createIndexedFindCommand($criteria, $fields, $values)` | a SELECT command matching `$criteria` AND the index criteria; SQL drivers AND-combine the conditions, document drivers merge filter docs |

## Implementations

- [`TDbCommandBuilder`](./TDbCommandBuilder.md) and every driver-specific builder subclass ([`TMysqlCommandBuilder`](./Mysql/TMysqlCommandBuilder.md), [`TSqliteCommandBuilder`](./Sqlite/TSqliteCommandBuilder.md), [`TPgsqlCommandBuilder`](./Pgsql/TPgsqlCommandBuilder.md), [`TSqlSrvCommandBuilder`](./SqlSrv/TSqlSrvCommandBuilder.md), [`TOracleCommandBuilder`](./Oracle/TOracleCommandBuilder.md), [`TIbmCommandBuilder`](./Ibm/TIbmCommandBuilder.md), [`TFirebirdCommandBuilder`](./Firebird/TFirebirdCommandBuilder.md)).
- Non-SQL builders in Prado Data plugins implement it via [`IDataCommandBuilder`](./IDataCommandBuilder.md).

## See Also

- [`IDataCommandBuilder`](./IDataCommandBuilder.md) — parent interface adding the SQL-centric CRUD factories
- [`IDbCommandBuilder`](./IDbCommandBuilder.md) — SQL-string composition helpers
- [`TSqlCriteria`](../DataGateway/TSqlCriteria.md) — SQL criteria returned by the criteria factories
