# Data/Common/Mysql/TMysqlTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Mysql](./INDEX.md) / **`TMysqlTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Mysql/TMysqlTableInfo.php`
**Namespace:** `Prado\Data\Common\Mysql`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Implements:** [`IDataHasSchema`](../IDataHasSchema.md)
**Since:** 3.1

## Overview
`TMysqlTableInfo` is the table metadata created by [`TMysqlMetaData`](./TMysqlMetaData.md). In MySQL the schema is the database name; it implements `IDataHasSchema`, so `getSchemaName()` returns the database name when `TMysqlMetaData` read one from a `database.table` name and `null` otherwise.

## Overrides

| Method | Behavior |
|---|---|
| `getTableFullName()` | ``` `schema`.`table` ``` with a schema, otherwise `` `table` `` |
| `createCommandBuilder($connection)` | Returns a [`TMysqlCommandBuilder`](./TMysqlCommandBuilder.md) |

## See Also

- [TDbTableInfo](../TDbTableInfo.md) - Base class
- [TMysqlMetaData](./TMysqlMetaData.md) - Creates instances
- [TMysqlCommandBuilder](./TMysqlCommandBuilder.md) - Returned by `createCommandBuilder()`
