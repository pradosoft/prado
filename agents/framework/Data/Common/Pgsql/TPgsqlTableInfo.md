# Data/Common/Pgsql/TPgsqlTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Pgsql](./INDEX.md) / **`TPgsqlTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Pgsql/TPgsqlTableInfo.php`
**Namespace:** `Prado\Data\Common\Pgsql`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Implements:** [`IDataHasSchema`](../IDataHasSchema.md)
**Since:** 3.1

## Overview
`TPgsqlTableInfo` is the table metadata created by [`TPgsqlMetaData`](./TPgsqlMetaData.md). It implements `IDataHasSchema` (it was `IDbHasSchema` before 4.3.3), so `getSchemaName()` returns the schema the metadata resolved (the default schema for an unqualified name).

## Overrides

| Method | Behavior |
|---|---|
| `getTableFullName()` | `schema.table` with a schema, otherwise `table`; the parts are not quoted |
| `createCommandBuilder($connection)` | Returns a [`TPgsqlCommandBuilder`](./TPgsqlCommandBuilder.md) |

## See Also

- [TDbTableInfo](../TDbTableInfo.md) - Base class
- [TPgsqlMetaData](./TPgsqlMetaData.md) - Creates instances
- [TPgsqlCommandBuilder](./TPgsqlCommandBuilder.md) - Returned by `createCommandBuilder()`
