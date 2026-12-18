# Data/Common/Ibm/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Ibm`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

IBM DB2 driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `ibm`). Requires the `pdo_ibm` extension; tested against DB2 LUW 9.7+.

## Classes

- **[`TIbmMetaData`](./TIbmMetaData.md)** — Extends `TDbMetaData`. `SYSCAT.*` queries for columns, keys, and views; `DefaultSchema` resolves from `VALUES CURRENT SCHEMA`; double-quote quoting.

- **[`TIbmTableInfo`](./TIbmTableInfo.md)** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Full name is `"SCHEMA"."TABLE"`.

- **[`TIbmTableColumn`](./TIbmTableColumn.md)** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; identity columns report `hasSequence()`.

- **[`TIbmCommandBuilder`](./TIbmCommandBuilder.md)** — Extends `TDbCommandBuilder`. `FETCH FIRST` and `OFFSET ... FETCH NEXT` paging, `MERGE` upsert family, `IDENTITY_VAL_LOCAL()` last insert id.

## Conventions

- DB2 quotes identifiers with double quotes and stores them in upper case; names must not contain a double quote (`assertIdentifier()`).
- `findTableNames()` returns base tables (`TYPE = 'T'`), not views.
- Upsert and insert-or-ignore require an active transaction.
- Identity detection: `SYSCAT.COLUMNS.IDENTITY = 'Y'`.
