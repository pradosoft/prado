# Data/Common/Mysql/SUMMARY.md

MySQL/MariaDB driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `mysql`).

## Classes

- **`TMysqlMetaData`** — Extends `TDbMetaData`. `SHOW FULL FIELDS` and `SHOW INDEX` for columns and primary keys, `INFORMATION_SCHEMA` for foreign keys, case-insensitive table-name resolution, backtick quoting.

- **`TMysqlTableInfo`** — Extends `TDbTableInfo`; implements `IDataHasSchema` (the schema is the database). Full name is `` `db`.`table` ``.

- **`TMysqlTableColumn`** — Extends `TDbTableColumn`. Type map (`tinyint(1)` is boolean), `getAutoIncrement()`/`hasSequence()`, `getColumnType()`, `getDbTypeValues()` for `enum`/`set`.

- **`TMysqlCommandBuilder`** — Extends `TDbCommandBuilder`. `INSERT IGNORE` and `ON DUPLICATE KEY UPDATE` for the upsert family.
