# Data/Common/Pgsql/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Pgsql`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

PostgreSQL driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `pgsql`).

## Classes

- **[`TPgsqlMetaData`](./TPgsqlMetaData.md)** — Extends `TDbMetaData`. `pg_catalog` queries for columns, keys, serials, and views; `DefaultSchema` (default `public`); double-quote quoting; unquoted table names fold to lower case.

- **[`TPgsqlTableInfo`](./TPgsqlTableInfo.md)** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Full name is `schema.table`, unquoted.

- **[`TPgsqlTableColumn`](./TPgsqlTableColumn.md)** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; serial columns carry a `SequenceName`.

- **[`TPgsqlCommandBuilder`](./TPgsqlCommandBuilder.md)** — Extends `TDbCommandBuilder`. `ON CONFLICT` upsert and insert-or-ignore, `ILIKE` search restricted to text columns.

## Conventions

- PostgreSQL quotes identifiers with double quotes; `TPgsqlTableInfo::getTableFullName()` does not quote.
- Serial columns are found through `pg_depend` or a `nextval()` default; their `SequenceName` is schema-qualified.
- Schema-qualified table names (`schema.table`) are supported; the default schema is `public`.
- Upsert needs no transaction; `$conflictColumns` must name a unique index or constraint.
