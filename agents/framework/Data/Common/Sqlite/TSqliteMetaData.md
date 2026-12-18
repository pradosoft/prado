# Data/Common/Sqlite/TSqliteMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Sqlite](./INDEX.md) / **`TSqliteMetaData`**

## Class Info
**Location:** `framework/Data/Common/Sqlite/TSqliteMetaData.php`
**Namespace:** `Prado\Data\Common\Sqlite`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 3.1

## Overview
`TSqliteMetaData` introspects SQLite tables and views into [`TSqliteTableInfo`](./TSqliteTableInfo.md) objects with [`TSqliteTableColumn`](./TSqliteTableColumn.md) columns. It is selected for the PDO `sqlite` and `sqlite2` drivers by `TDbDriverCapabilities::getMetaDataClass()`. SQLite has no schemas, so table info does not implement `IDataHasSchema`.

## Introspection

| Information | Source |
|---|---|
| Columns, keys, defaults | `PRAGMA table_info('table')` |
| Foreign keys | `PRAGMA foreign_key_list('table')`, grouped per referenced table as `['table' => ..., 'keys' => [from => to]]` |
| View flag | `sqlite_master` row of type `view` with the table name |

Single quotes are stripped from the requested table name before the lookup. A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`.

## Column Info Built

| `PRAGMA table_info` field | Column info |
|---|---|
| `name` | `ColumnId`; `ColumnName` is the double-quoted name |
| `notnull` = 0 | `AllowNull` true |
| `pk` > 0 | `IsPrimaryKey`; the primary key list follows the `pk` position, so a composite key lists every column in key order |
| `type` = `integer`, `pk` = 1, and one key column | `AutoIncrement` (the rowid alias) |
| `dflt_value` | `DefaultValue` |
| `type` | `DbType` lower-cased with `(n)` removed; `(n)` becomes `ColumnSize`, `(p,s)` becomes `NumericPrecision` and `NumericScale` |

A non-integer `PRIMARY KEY` without `NOT NULL` reports `AllowNull` true, as SQLite stores NULL in it. A column is a foreign key when it appears in a `foreign_key_list` `from` list.

## Identifier Quoting

`quoteTableName()`, `quoteColumnName()`, and `quoteColumnAlias()` wrap names in double quotes (SQL standard identifier quoting). `findTableNames($schema = '')` ignores `$schema` and returns the distinct `tbl_name` values of `sqlite_master` except `sqlite_sequence`; indexes and triggers share the column, so the result can include names that are not tables or views.

## Change Log

- 4.3.3 — Identifiers are quoted with double quotes; single quotes made a string literal and failed with SQLITE_RANGE in `ORDER BY`.
- 4.3.3 — Composite primary keys list every key column in key order, and only a lone `INTEGER PRIMARY KEY` is auto-increment.
- 4.3.3 — `notnull` and `pk` are read as integers, so nullability and key columns are correct.

## See Also

- [TDbMetaData](../TDbMetaData.md) - Base class
- [TSqliteTableInfo](./TSqliteTableInfo.md) - Table info created
- [TSqliteTableColumn](./TSqliteTableColumn.md) - Column objects created
