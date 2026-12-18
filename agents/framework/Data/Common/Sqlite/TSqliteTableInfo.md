# Data/Common/Sqlite/TSqliteTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Sqlite](./INDEX.md) / **`TSqliteTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Sqlite/TSqliteTableInfo.php`
**Namespace:** `Prado\Data\Common\Sqlite`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Since:** 3.1

## Overview
`TSqliteTableInfo` is the table metadata created by [`TSqliteMetaData`](./TSqliteMetaData.md). SQLite has no schemas, so the class does not implement `IDataHasSchema` and `getSchemaName()` is always `null`.

## Overrides

| Method | Behavior |
|---|---|
| `getTableFullName()` | The table name in double quotes, e.g. `"users"` |
| `createCommandBuilder($connection)` | Returns a [`TSqliteCommandBuilder`](./TSqliteCommandBuilder.md) |

## Change Log

- 4.3.3 — `getTableFullName()` uses double quotes in place of single quotes, which are a string literal.

## See Also

- [TDbTableInfo](../TDbTableInfo.md) - Base class
- [TSqliteMetaData](./TSqliteMetaData.md) - Creates instances
- [TSqliteCommandBuilder](./TSqliteCommandBuilder.md) - Returned by `createCommandBuilder()`
