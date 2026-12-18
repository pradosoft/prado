# Data/Common/Ibm/TIbmTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Ibm](./INDEX.md) / **`TIbmTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Ibm/TIbmTableInfo.php`
**Namespace:** `Prado\Data\Common\Ibm`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Implements:** [`IDataHasSchema`](../IDataHasSchema.md)
**Since:** 4.3.3

## Overview
`TIbmTableInfo` is the table metadata created by [`TIbmMetaData`](./TIbmMetaData.md). It implements [`IDataHasSchema`](../IDataHasSchema.md) (it was `IDbHasSchema` before 4.3.3), so `getSchemaName()` returns the upper-cased DB2 schema name.

## Overrides

| Method | Return | Description |
|--------|--------|-------------|
| `getTableFullName()` | `string` | Returns `"SCHEMA"."TABLE"` when a schema is set, or `"TABLE"` if not (upper-case names). |
| `createCommandBuilder($connection)` | [`TIbmCommandBuilder`](./TIbmCommandBuilder.md) | Creates a DB2-specific command builder for this table. |

## See Also

- [TIbmMetaData](./TIbmMetaData.md) - Creates instances of this class
- [TIbmCommandBuilder](./TIbmCommandBuilder.md) - Builder created by this class
- [IDataHasSchema](../IDataHasSchema.md) - Marker interface (implemented — DB2 supports schemas)
- [TDbTableInfo](../TDbTableInfo.md) - Base class
