# Data/Common/Sqlite/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Sqlite`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

SQLite driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `sqlite`, `sqlite2`).

## Classes

- **[`TSqliteMetaData`](./TSqliteMetaData.md)** — Extends `TDbMetaData`. `PRAGMA table_info` and `PRAGMA foreign_key_list`; composite primary keys in key order; double-quote quoting.

- **[`TSqliteTableInfo`](./TSqliteTableInfo.md)** — Extends `TDbTableInfo`. No schema (`IDataHasSchema` is not implemented). Full name is the double-quoted table name.

- **[`TSqliteTableColumn`](./TSqliteTableColumn.md)** — Extends `TDbTableColumn`. Type map plus SQLite type-affinity fallback; only a lone `INTEGER PRIMARY KEY` is auto-increment.

- **[`TSqliteCommandBuilder`](./TSqliteCommandBuilder.md)** — Extends `TDbCommandBuilder`. `INSERT OR IGNORE` and `ON CONFLICT` upsert; `LIMIT`/`OFFSET` only when a limit or offset is above zero.

## Conventions

- SQLite quotes identifiers with double quotes; single quotes are string literals.
- The rowid alias is the only auto-increment column; `getSequenceName()` is null.
- `ON CONFLICT` upsert needs SQLite 3.24 or later.
- Upsert needs no transaction.
