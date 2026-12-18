# Data/Common/IDbCommandBuilder

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDbCommandBuilder`**

## Interface Info
**Location:** `framework/Data/Common/IDbCommandBuilder.php`
**Namespace:** `Prado\Data\Common`
**Extends:** [`IDataCommandBuilder`](./IDataCommandBuilder.md)
**Since:** 4.3.3

## Overview

`IDbCommandBuilder` is the discovery marker for command builders that compose SQL text. The driver-agnostic CRUD factory surface lives on the parent [`IDataCommandBuilder`](./IDataCommandBuilder.md); this sub-interface adds the SQL-string composition helpers (LIMIT/OFFSET, ORDER BY, search expressions, SELECT field lists, combined criteria application) that non-SQL drivers have no analog for.

It mirrors the [`IDataConnection`](../IDataConnection.md)/[`IDbConnection`](../IDbConnection.md) discovery-marker pattern: code that must only run over SQL/PDO builders type-checks against `IDbCommandBuilder`.

Implemented by [`TDbCommandBuilder`](./TDbCommandBuilder.md) and every driver-specific builder subclass.

## Interface Methods

| Method | Description |
|--------|-------------|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Appends `LIMIT`/`OFFSET` clauses in the driver-specific dialect; negative values mean no limit / no offset. |
| `applyOrdering($sql, $ordering)` | Appends an `ORDER BY` clause from column-name → direction (`'asc'`/`'desc'`) pairs. |
| `getSearchExpression($fields, $keywords)` | SQL search condition (WHERE fragment) for the given column IDs and space-separated keywords; empty when no terms or fields are given. |
| `getSelectFieldList($data = '*')` | SELECT-list column expressions — `'*'` for all columns, null for the table's default list, a comma-separated string, or an associative data array whose keys are column names; returns fully quoted expressions. |
| `applyCriterias($sql, $parameters = [], $ordering = [], $limit = -1, $offset = -1)` | Applies WHERE parameters, `ORDER BY`, and `LIMIT`/`OFFSET` to a SQL string and returns a ready-to-execute [`IDataCommand`](../IDataCommand.md). |
| `getIndexCondition(array $fields, array $values, ?IDataTableInfo $table = null): string` | SQL condition matching index column values: an `IN` list for one column, an `OR` of `AND`-joined equalities for several, `1=0` for no values. `TDataGatewayCommand::getIndexKeyCondition()` calls it on the gateway's builder; the portable equivalent for non-SQL drivers is [`IDataCriteriaBuilder::createIndexCriteria()`](./IDataCriteriaBuilder.md). (@since 4.3.3) |

## See Also

- [`IDataCommandBuilder`](./IDataCommandBuilder.md) — parent driver-agnostic CRUD contract
- [`TDbCommandBuilder`](./TDbCommandBuilder.md) — canonical SQL implementation
- [`IDbMetaData`](./IDbMetaData.md) — companion discovery marker for metadata quoting helpers
