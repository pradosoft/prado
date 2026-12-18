# Data/Common/Firebird/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Firebird`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

Firebird driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `firebird`, `interbase`). Requires the `pdo_firebird` extension; tested against Firebird 2.5+.

Firebird has **no schema namespace**; all tables are unique within a database file. Unquoted identifiers are stored in upper case in the system tables; the driver upper-cases names for `RDB$` queries and returns lower-case column ids.

## Classes

- **[`TFirebirdMetaData`](./TFirebirdMetaData.md)** — Extends `TDbMetaData`. `RDB$RELATION_FIELDS`, `RDB$FIELDS`, and constraint tables; full `RDB$FIELD_TYPE` map including Firebird 3+ and 4+ types; double-quote quoting.

- **[`TFirebirdTableInfo`](./TFirebirdTableInfo.md)** — Extends `TDbTableInfo`. Does **not** implement `IDataHasSchema`. Full name is the double-quoted, upper-cased table name.

- **[`TFirebirdTableColumn`](./TFirebirdTableColumn.md)** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; IDENTITY columns (Firebird 3+) report `hasSequence()`.

- **[`TFirebirdCommandBuilder`](./TFirebirdCommandBuilder.md)** — Extends `TDbCommandBuilder`. `SELECT FIRST n SKIP m` paging, `INSERT ... RETURNING` for the identity value, `MERGE` upsert family with typed `CAST` parameters.

## Conventions

- Firebird quotes identifiers with double quotes.
- `RDB$IDENTITY_TYPE`: `0` is `ALWAYS`, `1` is `BY DEFAULT` (Firebird 3+).
- BLOB sub-type `1` is `TEXT`; sub-type `0` is binary.
- Numeric scale is stored as a negative integer; the driver reports its absolute value.
- Upsert and insert-or-ignore require an active transaction.
