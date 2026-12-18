# Data/Common/Oracle/TOracleTableColumn

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Oracle](./INDEX.md) / **`TOracleTableColumn`**

## Class Info
**Location:** `framework/Data/Common/Oracle/TOracleTableColumn.php`
**Namespace:** `Prado\Data\Common\Oracle`
**Extends:** [`TDbTableColumn`](../TDbTableColumn.md)
**Since:** 3.1

## Overview
`TOracleTableColumn` is the column metadata created by [`TOracleMetaData`](./TOracleMetaData.md). It only overrides `getPHPType()`.

## Type Mapping

`getPHPType()` looks the lower-cased `DbType` up in a type map that holds one entry, `numeric` (returned as the PHP type name `'numeric'`). Oracle reports `NUMBER`, never `numeric`, so every Oracle column resolves to `string` and binds as `PARAM_STR`. `getSequenceName()` is never set, so `hasSequence()` is false.

## See Also

- [TDbTableColumn](../TDbTableColumn.md) - Base class and info keys
- [TOracleMetaData](./TOracleMetaData.md) - Populates the info array
