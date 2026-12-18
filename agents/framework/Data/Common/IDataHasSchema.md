# Data/Common/IDataHasSchema

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataHasSchema`**

## Interface Info
**Location:** `framework/Data/Common/IDataHasSchema.php`
**Namespace:** `Prado\Data\Common`
**Since:** 4.3.3

## Overview

`IDataHasSchema` is an empty marker interface for table-info classes whose underlying engine supports the concept of a schema — an owner or namespace that groups tables within a database. It is a capability declaration rather than a method contract, following the marker-interface pattern used elsewhere in the framework.

`TDbTableInfo::getSchemaName()` returns a non-null value only when the concrete class implements this interface; for schema-less drivers it always returns `null`, even if a value were written to the info array.

## Implementing Drivers

| Implements `IDataHasSchema` | Drivers |
|---|---|
| Yes | MySQL, PostgreSQL, SQL Server, IBM DB2, Oracle |
| No | SQLite, Firebird (no schema namespace) |

## Renamed from IDbHasSchema

The interface was called `IDbHasSchema` before 4.3.3 and was renamed to `IDataHasSchema` to follow the driver-portability naming (`IData*` = driver-agnostic capability). References in code and documentation should use the new name.

## See Also

- [`IDataTableInfo`](./IDataTableInfo.md) — table-info contract
- [`TDbTableInfo`](./TDbTableInfo.md) — base implementation with the schema-gated `getSchemaName()`
- [`IDataSchemalessTableInfo`](./IDataSchemalessTableInfo.md) — related but distinct capability: no authoritative column metadata at all
