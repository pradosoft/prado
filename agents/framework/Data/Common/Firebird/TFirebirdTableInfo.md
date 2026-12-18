# Data/Common/Firebird/TFirebirdTableInfo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Firebird](./INDEX.md) / **`TFirebirdTableInfo`**

## Class Info
**Location:** `framework/Data/Common/Firebird/TFirebirdTableInfo.php`
**Namespace:** `Prado\Data\Common\Firebird`
**Extends:** [`TDbTableInfo`](../TDbTableInfo.md)
**Since:** 4.3.3

## Overview
`TFirebirdTableInfo` is the table metadata created by [`TFirebirdMetaData`](./TFirebirdMetaData.md). Firebird has no schema namespace; table names are unique within a database file. The class does **not** implement [`IDataHasSchema`](../IDataHasSchema.md) (formerly `IDbHasSchema`), so `getSchemaName()` always returns `null`.

## Overrides

| Method | Return | Description |
|--------|--------|-------------|
| `getTableFullName()` | `string` | Returns the double-quoted, uppercased table name: `"TABLE_NAME"`. |
| `createCommandBuilder($connection)` | [`TFirebirdCommandBuilder`](./TFirebirdCommandBuilder.md) | Creates a Firebird-specific command builder for this table. |

## See Also

- [TFirebirdMetaData](./TFirebirdMetaData.md) - Creates instances of this class
- [TFirebirdCommandBuilder](./TFirebirdCommandBuilder.md) - Builder created by this class
- [IDataHasSchema](../IDataHasSchema.md) - Marker interface (not implemented — Firebird has no schema)
- [TDbTableInfo](../TDbTableInfo.md) - Base class
