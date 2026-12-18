# Data/Common/IDbMetaData

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDbMetaData`**

## Interface Info
**Location:** `framework/Data/Common/IDbMetaData.php`
**Namespace:** `Prado\Data\Common`
**Extends:** [`IDataMetaData`](./IDataMetaData.md)
**Since:** 4.3.3

## Overview

`IDbMetaData` is the discovery marker for metadata classes that perform SQL identifier quoting. All driver-agnostic schema introspection lives on the parent [`IDataMetaData`](./IDataMetaData.md); this sub-interface adds the quoting helpers needed by code that composes SQL text.

It mirrors the [`IDataConnection`](../IDataConnection.md)/[`IDbConnection`](../IDbConnection.md) discovery-marker pattern: code that must only run over SQL/PDO metadata handlers type-checks against `IDbMetaData`.

Implemented by [`TDbMetaData`](./TDbMetaData.md) and every driver-specific metadata subclass.

## Interface Methods

| Method | Description |
|--------|-------------|
| `quoteTableName($name)` | Quotes a table name for use in SQL queries. |
| `quoteColumnName($name)` | Quotes a column name for use in SQL queries. |
| `quoteColumnAlias($name)` | Quotes a column alias (the `alias` in `AS alias`) for use in SQL queries. |

## See Also

- [`IDataMetaData`](./IDataMetaData.md) — parent driver-agnostic introspection contract
- [`TDbMetaData`](./TDbMetaData.md) — canonical SQL implementation (delimiter-aware quoting)
- [`IDbCommandBuilder`](./IDbCommandBuilder.md) — companion discovery marker for command builders
