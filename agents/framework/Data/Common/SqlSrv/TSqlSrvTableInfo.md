# Data/Common/SqlSrv/TSqlSrvTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [SqlSrv](./INDEX.md) / **`TSqlSrvTableInfo`**

## Class Info
**Location:** `framework/Data/Common/SqlSrv/TSqlSrvTableInfo.php`
**Namespace:** `Prado\Data\Common\SqlSrv`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Implements:** [`IDataHasSchema`](../IDataHasSchema.md)
**Since:** 4.3.3 (replaces the removed `Mssql` classes)

## Overview
`TSqlSrvTableInfo` is the table metadata created by [`TSqlSrvMetaData`](./TSqlSrvMetaData.md). It implements `IDataHasSchema`, so `getSchemaName()` returns the schema (for example `dbo`), and it adds the catalog (database) name.

## Members

| Member | Behavior |
|---|---|
| `getCatalogName()` | The catalog (database) name from the `CatalogName` info key. |
| `getTableFullName()` | ``[catalog].[schema].[table]`` |
| `createCommandBuilder($connection)` | Returns a [`TSqlSrvCommandBuilder`](./TSqlSrvCommandBuilder.md) |

## See Also

- [TDbTableInfo](../TDbTableInfo.md) - Base class
- [TSqlSrvMetaData](./TSqlSrvMetaData.md) - Creates instances
- [TSqlSrvCommandBuilder](./TSqlSrvCommandBuilder.md) - Returned by `createCommandBuilder()`
