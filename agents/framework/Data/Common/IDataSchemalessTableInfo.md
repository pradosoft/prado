# Data/Common/IDataSchemalessTableInfo

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataSchemalessTableInfo`**

## Interface Info
**Location:** `framework/Data/Common/IDataSchemalessTableInfo.php`
**Namespace:** `Prado\Data\Common`
**Since:** 4.3.3

## Overview

`IDataSchemalessTableInfo` is an optional capability of a table-info object from a data store without a fixed column structure, such as a MongoDB collection. When `isSchemaless()` returns true, the column metadata of the table info is not authoritative, and the record's own properties define the persisted fields. The prado-activerecord package's `TActiveRecordGateway` checks this capability when it builds insert and update values.

| Table info | Implements | Field set |
|---|---|---|
| SQL drivers ([`TDbTableInfo`](./TDbTableInfo.md)) | no | the table-info column list |
| Schemaless store reporting `isSchemaless()` true | yes | the record's own properties |

This capability differs from [`IDataHasSchema`](./IDataHasSchema.md): a table info without `IDataHasSchema` (SQLite, Firebird) still has fixed columns and only lacks a schema namespace.

## Interface Methods

| Method | Description |
|--------|-------------|
| `isSchemaless(): bool` | True when the record's own properties define the persisted fields. |

## See Also

- [`IDataTableInfo`](./IDataTableInfo.md) — table-info contract
- [`IDataHasSchema`](./IDataHasSchema.md) — schema-namespace capability marker
- [`TDbTableInfo`](./TDbTableInfo.md) — base SQL implementation (not schemaless)
