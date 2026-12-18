# Data/Common/Mysql/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / **`Mysql`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Common Directory |

## Purpose

MySQL/MariaDB driver-specific implementations of the database metadata and query-builder abstractions (PDO driver `mysql`).

## Classes

- **[`TMysqlMetaData`](./TMysqlMetaData.md)** — Extends `TDbMetaData`. `SHOW FULL FIELDS` and `SHOW INDEX` for columns and primary keys, `INFORMATION_SCHEMA` for foreign keys, case-insensitive table-name resolution, backtick quoting.

- **[`TMysqlTableInfo`](./TMysqlTableInfo.md)** — Extends `TDbTableInfo`; implements `IDataHasSchema` (the schema is the database). Full name is `` `db`.`table` ``.

- **[`TMysqlTableColumn`](./TMysqlTableColumn.md)** — Extends `TDbTableColumn`. Type map (`tinyint(1)` is boolean), `getAutoIncrement()`/`hasSequence()`, `getColumnType()`, `getDbTypeValues()` for `enum`/`set`.

- **[`TMysqlCommandBuilder`](./TMysqlCommandBuilder.md)** — Extends `TDbCommandBuilder`. `INSERT IGNORE` and `ON DUPLICATE KEY UPDATE` for the upsert family.

## Conventions

- MySQL quotes identifiers with backticks.
- `auto_increment` columns report `hasSequence()` true; `getSequenceName()` is null.
- `enum`/`set` values are available through `getDbTypeValues()`; the scaffold uses them to render choices.
- Upsert needs no transaction.
