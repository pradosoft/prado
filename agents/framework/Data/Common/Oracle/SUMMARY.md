# Data/Common/Oracle/SUMMARY.md

Oracle driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `oci`), plus the command class that avoids the `pdo_oci` prepared-statement crash.

## Classes

- **`TOracleMetaData`** — Extends `TDbMetaData`. `ALL_TAB_COLUMNS`, `ALL_CONSTRAINTS`, and `ALL_OBJECTS` queries; `DefaultSchema` resolves lazily from `SELECT USER FROM DUAL`; identifiers are not quoted.

- **`TOracleTableInfo`** — Extends `TDbTableInfo`; implements `IDataHasSchema` (the schema is the owner). Full name is `owner.table`, or the table alone without an owner.

- **`TOracleTableColumn`** — Extends `TDbTableColumn`. No effective type map: every column is `string`.

- **`TOracleCommandBuilder`** — Extends `TDbCommandBuilder`. `ROW_NUMBER()` paging (or `OFFSET`/`FETCH` without a table), `MERGE` from `DUAL` for the upsert family, text-column search.

- **`TOracleDbCommand`** — Extends `TDbCommand`. Substitutes bound values into the SQL with `PDO::quote()` instead of preparing a statement (@since 4.4.0).
