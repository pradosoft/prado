# Data/Common/Sqlite/SUMMARY.md

SQLite driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `sqlite`, `sqlite2`).

## Classes

- **`TSqliteMetaData`** — Extends `TDbMetaData`. `PRAGMA table_info` and `PRAGMA foreign_key_list`; composite primary keys in key order; double-quote quoting.

- **`TSqliteTableInfo`** — Extends `TDbTableInfo`. No schema (`IDataHasSchema` is not implemented). Full name is the double-quoted table name.

- **`TSqliteTableColumn`** — Extends `TDbTableColumn`. Type map plus SQLite type-affinity fallback; only a lone `INTEGER PRIMARY KEY` is auto-increment.

- **`TSqliteCommandBuilder`** — Extends `TDbCommandBuilder`. `INSERT OR IGNORE` and `ON CONFLICT` upsert; `LIMIT`/`OFFSET` only when a limit or offset is above zero.
