# Data/Common/Oracle/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Oracle`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

Oracle driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `oci`), plus the command class that avoids the `pdo_oci` prepared-statement crash.

## Classes

- **[`TOracleMetaData`](./TOracleMetaData.md)** — Extends `TDbMetaData`. `ALL_TAB_COLUMNS`, `ALL_CONSTRAINTS`, and `ALL_OBJECTS` queries; `DefaultSchema` resolves lazily from `SELECT USER FROM DUAL`; identifiers are not quoted.

- **[`TOracleTableInfo`](./TOracleTableInfo.md)** — Extends `TDbTableInfo`; implements `IDataHasSchema` (the schema is the owner). Full name is `owner.table`, or the table alone without an owner.

- **[`TOracleTableColumn`](./TOracleTableColumn.md)** — Extends `TDbTableColumn`. No effective type map: every column is `string`.

- **[`TOracleCommandBuilder`](./TOracleCommandBuilder.md)** — Extends `TDbCommandBuilder`. `ROW_NUMBER()` paging (or `OFFSET`/`FETCH` without a table), `MERGE` from `DUAL` for the upsert family, text-column search.

- **[`TOracleDbCommand`](./TOracleDbCommand.md)** — Extends `TDbCommand`. Substitutes bound values into the SQL with `PDO::quote()` instead of preparing a statement (@since 4.4.0).

## Conventions

- Oracle dictionary views store unquoted identifiers in upper case; the metadata upper-cases names for SQL and keeps the caller's case in the table info.
- Column and table names are not quoted, and sequence detection is not implemented.
- Upsert and insert-or-ignore require an active transaction.
- `TDbConnection::createCommand()` returns a `TOracleDbCommand` for `pdo_oci` through `TDbDriverCapabilities::getCommandClass()`.
