# Data/Common/IDbColumn

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDbColumn`**

## Interface Info
**Location:** `framework/Data/Common/IDbColumn.php`
**Namespace:** `Prado\Data\Common`
**Extends:** [`IDataColumn`](./IDataColumn.md)
**Since:** 4.3.3

## Overview

`IDbColumn` is the discovery marker for column metadata classes whose bind-parameter tokens are PDO `PARAM_*` integers. All `IDbColumn` implementations are also [`IDataColumn`](./IDataColumn.md); the driver-agnostic accessors — including the canonical bind-token method `getParamType()` — live there.

It mirrors the [`IDataConnection`](../IDataConnection.md)/[`IDbConnection`](../IDbConnection.md) discovery-marker pattern: code that must only run over SQL/PDO drivers type-checks against `IDbColumn`.

## Interface Methods

| Method | Description |
|--------|-------------|
| `getPdoType()` | PDO `PARAM_*` token for the column. **Deprecated since 4.3.3** — use [`IDataColumn::getParamType()`](./IDataColumn.md); the method forwards to it. |

## Implementations

- [`TDbTableColumn`](./TDbTableColumn.md) — base SQL column metadata; all driver `T{Driver}TableColumn` subclasses inherit the implementation.

## See Also

- [`IDataColumn`](./IDataColumn.md) — parent driver-agnostic contract
- [`TDbTableColumn`](./TDbTableColumn.md) — SQL implementation
- [`IDbMetaData`](./IDbMetaData.md) — companion discovery marker for metadata classes
