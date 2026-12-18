# Data/Common/Firebird/SUMMARY.md

Firebird driver-specific implementations of the database metadata and query-builder abstractions (PDO drivers `firebird`, `interbase`). Requires the `pdo_firebird` extension; tested against Firebird 2.5+.

## Classes

- **`TFirebirdMetaData`** — Extends `TDbMetaData`. `RDB$RELATION_FIELDS`, `RDB$FIELDS`, and constraint tables; full `RDB$FIELD_TYPE` map including Firebird 3+ and 4+ types; double-quote quoting.

- **`TFirebirdTableInfo`** — Extends `TDbTableInfo`. Does **not** implement `IDataHasSchema`. Full name is the double-quoted, upper-cased table name.

- **`TFirebirdTableColumn`** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; IDENTITY columns (Firebird 3+) report `hasSequence()`.

- **`TFirebirdCommandBuilder`** — Extends `TDbCommandBuilder`. `SELECT FIRST n SKIP m` paging, `INSERT ... RETURNING` for the identity value, `MERGE` upsert family with typed `CAST` parameters.
