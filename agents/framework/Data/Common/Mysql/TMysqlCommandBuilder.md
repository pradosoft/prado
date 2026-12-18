# Data/Common/Mysql/TMysqlCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Mysql](./INDEX.md) / **`TMysqlCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Mysql/TMysqlCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Mysql`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 3.1

## Overview
`TMysqlCommandBuilder` is the MySQL/MariaDB command builder returned by [`TMysqlTableInfo::createCommandBuilder()`](./TMysqlTableInfo.md). The base class already produces MySQL-compatible `LIMIT`/`OFFSET`, `ORDER BY`, and `LIKE` search SQL, and the column objects supply the backtick quoting, so the only overrides are the two upsert-family factories (@since 4.3.3). Both return an `IDataCommand`.

## Dialect Overrides

| Method | SQL emitted |
|---|---|
| `createInsertOrIgnoreCommand(array $data)` | `INSERT IGNORE INTO t(cols) VALUES (:cols)` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | `INSERT INTO t(cols) VALUES (:cols) ON DUPLICATE KEY UPDATE col=VALUES(col), col2=:_upsert_col2`; `INSERT IGNORE` when no update part remains |

`createUpsertCommand()` `$updateData` modes:

| `$updateData` | Update clause |
|---|---|
| `null` | every column of `$data` that is not a conflict column, as ``col=VALUES(col)`` |
| `[]` | none; the statement falls back to `INSERT IGNORE` |
| `['a', 'b']` (integer keys) | those columns as ``col=VALUES(col)`` |
| `['a' => 5]` (string keys) | those columns bound to `:_upsert_a` with the given value |
| mixed | integer keys use `VALUES(col)`, string keys use bound values |

## Gotchas

- MySQL has no explicit conflict target: `ON DUPLICATE KEY UPDATE` reacts to any unique or primary key. `$conflictColumns` (default: the table's primary keys, via `resolveConflictColumns()`) only decides which columns the `null` mode leaves out of the update clause.
- No transaction is required (unlike the MERGE-based drivers).
- `VALUES(col)` is deprecated in MySQL 8.0.20+ but still supported.

## See Also

- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and the shared upsert resolution helpers
- [TMysqlTableInfo](./TMysqlTableInfo.md) - Creates this builder
- [TMysqlMetaData](./TMysqlMetaData.md) - Introspection that feeds the column objects
