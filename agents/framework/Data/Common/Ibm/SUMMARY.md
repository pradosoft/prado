# Data/Common/Ibm/SUMMARY.md

IBM DB2 driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `ibm`). Requires the `pdo_ibm` extension; tested against DB2 LUW 9.7+.

## Classes

- **`TIbmMetaData`** — Extends `TDbMetaData`. `SYSCAT.*` queries for columns, keys, and views; `DefaultSchema` resolves from `VALUES CURRENT SCHEMA`; double-quote quoting.

- **`TIbmTableInfo`** — Extends `TDbTableInfo`; implements `IDataHasSchema`. Full name is `"SCHEMA"."TABLE"`.

- **`TIbmTableColumn`** — Extends `TDbTableColumn`. Type map for integer, boolean, and float types; identity columns report `hasSequence()`.

- **`TIbmCommandBuilder`** — Extends `TDbCommandBuilder`. `FETCH FIRST` and `OFFSET ... FETCH NEXT` paging, `MERGE` upsert family, `IDENTITY_VAL_LOCAL()` last insert id.
