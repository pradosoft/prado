# Data/Common/Pgsql/SUMMARY.md

PostgreSQL driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `pgsql`).

## Classes

- **`TPgsqlMetaData`** — Extends `TDbMetaData`. `pg_catalog` queries for columns, keys, serials, and views; `DefaultSchema` (default `public`); double-quote quoting; unquoted table names fold to lower case.

- **`TPgsqlTableInfo`** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Full name is `schema.table`, unquoted.

- **`TPgsqlTableColumn`** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; serial columns carry a `SequenceName`.

- **`TPgsqlCommandBuilder`** — Extends `TDbCommandBuilder`. `ON CONFLICT` upsert and insert-or-ignore, `ILIKE` search restricted to text columns.
