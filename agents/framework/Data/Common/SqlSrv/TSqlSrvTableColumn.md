# Data/Common/SqlSrv/TSqlSrvTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [SqlSrv](./INDEX.md) / **`TSqlSrvTableColumn`**

## Class Info
**Location:** `framework/Data/Common/SqlSrv/TSqlSrvTableColumn.php`
**Namespace:** `Prado\Data\Common\SqlSrv`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 4.3.3 (replaces the removed `Mssql` classes)

## Overview
`TSqlSrvTableColumn` is the column metadata created by [`TSqlSrvMetaData`](./TSqlSrvMetaData.md). It reports identity columns as sequences and excludes `timestamp` columns from writes.

## Members

| Member | Description |
|---|---|
| `getPHPType(): string` | Always `'string'`; there is no per-type map, so `getParamType()` is `PARAM_STR` for every column. |
| `getAutoIncrement(): bool` | True for an identity column (`AutoIncrement` info key); default false. |
| `hasSequence(): bool` | Returns `getAutoIncrement()`. `getSequenceName()` stays null. |
| `getIsExcluded(): bool` | True when `DbType` is `timestamp` (the row-version type, which cannot be written). |

## See Also

- [TDbTableColumn](../TDbTableColumn.md) - Base class and info keys
- [TSqlSrvMetaData](./TSqlSrvMetaData.md) - Populates the info array
