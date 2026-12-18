# Data/Common/Oracle/TOracleTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Oracle](./INDEX.md) / **`TOracleTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Oracle/TOracleTableInfo.php`
**Namespace:** `Prado\Data\Common\Oracle`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Implements:** [`IDataHasSchema`](../IDataHasSchema.md)
**Since:** 3.1

## Overview
`TOracleTableInfo` is the table metadata created by [`TOracleMetaData`](./TOracleMetaData.md). In Oracle the schema is the owner; the class implements `IDataHasSchema` (it was `IDbHasSchema` before 4.3.3), so `getSchemaName()` returns the owner the metadata resolved.

## Overrides

| Method | Behavior |
|---|---|
| `getTableFullName()` | `owner.table`; the table name alone when the schema is null or empty. The names are not quoted. |
| `createCommandBuilder($connection)` | Returns a [`TOracleCommandBuilder`](./TOracleCommandBuilder.md) |

## Change Log

- 4.3.3 — `getTableFullName()` is the table name when there is no schema; the name was `.table` (#1579).

## See Also

- [TDbTableInfo](../TDbTableInfo.md) - Base class
- [TOracleMetaData](./TOracleMetaData.md) - Creates instances
- [TOracleCommandBuilder](./TOracleCommandBuilder.md) - Returned by `createCommandBuilder()`
