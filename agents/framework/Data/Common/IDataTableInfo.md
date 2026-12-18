# Data/Common/IDataTableInfo

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataTableInfo`**

## Interface Info
**Location:** `framework/Data/Common/IDataTableInfo.php`
**Namespace:** `Prado\Data\Common`
**Since:** 4.3.3

## Overview

`IDataTableInfo` defines the contract for structured schema metadata about a single database table (or view). Implementations are returned by [`IDataMetaData::getTableInfo()`](./IDataMetaData.md) and are consumed by command builders, scaffold generators, and the Active Record layer.

The interface is shaped after [`TDbTableInfo`](./TDbTableInfo.md) (the canonical SQL implementation) but is intentionally decoupled from it, so application code and third-party plugins can supply custom implementations without coupling to the SQL class hierarchy. Terminology is relational (columns, primary keys, foreign keys) rather than document-store-centric.

## Interface Methods

| Method | Description |
|--------|-------------|
| `getTableName()` | Unqualified table or view name. |
| `getTableFullName()` | Fully-qualified table name (schema + table where applicable). |
| `getIsView()` | Whether this metadata describes a view rather than a base table. |
| `getColumns()` | All column metadata objects keyed by column name — an array for document drivers, or a `TMap` for the SQL implementation. |
| `getColumn($name)` | Column metadata for a specific column, or null if not found. |
| `getColumnNames()` | Names of all columns defined for the table. |
| `getLowerCaseColumnNames()` | Map of lower-cased column name to actual column name, consumed by `TDataGatewayCommand::extractMatchingConditions()` for case-insensitive dynamic-finder matching. (@since 4.3.3) |
| `getPrimaryKeys()` | Primary-key column names; empty array if none. |
| `getForeignKeys()` | Foreign-key descriptors (structure is driver-specific); empty array if none. |
| `createCommandBuilder($connection)` | Creates an [`IDataCommandBuilder`](./IDataCommandBuilder.md) bound to this table for the given connection. |

## See Also

- [`TDbTableInfo`](./TDbTableInfo.md) — SQL/PDO implementation
- [`IDataColumn`](./IDataColumn.md) — column objects returned by `getColumns()`/`getColumn()`
- [`IDataHasSchema`](./IDataHasSchema.md) — capability marker gating `getSchemaName()` on implementations
- [`IDataMetaData`](./IDataMetaData.md) — factory that returns table info via `getTableInfo()`
- [`IDataCommandBuilder`](./IDataCommandBuilder.md) — created by `createCommandBuilder()`
