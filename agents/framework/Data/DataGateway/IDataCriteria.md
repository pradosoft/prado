# Data/DataGateway/IDataCriteria

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`IDataCriteria`**

## Interface Info
**Location:** `framework/Data/DataGateway/IDataCriteria.php`
**Namespace:** `Prado\Data\DataGateway`
**Since:** 4.3.3

## Overview

`IDataCriteria` is the driver-agnostic contract for a query-criteria value object. It exposes only the fields every data store shares: bound parameters, ordering, limit, offset, and the select specification. Driver-specific predicates (SQL `WHERE` text, a MongoDB filter document, ...) live on the concrete class and are consumed by the matching driver's [`IDataCriteriaBuilder`](../Common/IDataCriteriaBuilder.md) / [`IDataCommandBuilder`](../Common/IDataCommandBuilder.md). It is one of the required interfaces of the portability roadmap described on [`IDataConnection`](../IDataConnection.md). [`TSqlCriteria`](./TSqlCriteria.md) is the SQL implementation; `TActiveRecordCriteria` extends it.

[`TTableGateway`](./TTableGateway.md) accepts any `IDataCriteria` as a criteria argument and passes it through to the command builder unchanged, so a non-SQL driver's criteria class works with the gateway; a string is wrapped in a `TSqlCriteria`. Anything else throws `dbtablegateway_invalid_criteria`.

## Interface Methods

| Method | Returns |
|--------|---------|
| `getParameters()` | `TAttributeCollection` of name to value pairs to bind. |
| `getOrdersBy()` | `TAttributeCollection` of column to direction (`'asc'` / `'desc'`). |
| `getLimit()` | `?int` maximum rows; `null` (the default) or a negative value means no limit. |
| `getOffset()` | `?int` rows to skip; `null` (the default) or a negative value means no offset. |
| `getSelect()` | The select-field specification; driver-defined (SQL string, column array, projection document). |

## Notes

- `TSqlCriteria` leaves `Limit` and `Offset` as `null` until set (not `-1`); command builders treat both as "not set" (`$limit >= 0` tests). A non-SQL implementation should be written to the same tolerance.
- The interface carries no condition accessor on purpose; the SQL `Condition` is specific to `TSqlCriteria`.

## See Also

- [`TSqlCriteria`](./TSqlCriteria.md) — SQL implementation
- [`TTableGateway`](./TTableGateway.md), [`TDataGatewayCommand`](./TDataGatewayCommand.md) — consumers
- [`IDataCriteriaBuilder`](../Common/IDataCriteriaBuilder.md) — builder side that turns a criteria into a command
