# Data/Common/Sqlite/TSqliteCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Sqlite](./INDEX.md) / **`TSqliteCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Sqlite/TSqliteCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Sqlite`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 3.1

## Overview
`TSqliteCommandBuilder` is the SQLite command builder returned by [`TSqliteTableInfo::createCommandBuilder()`](./TSqliteTableInfo.md). It overrides `LIMIT`/`OFFSET` handling and adds the upsert family (@since 4.3.3), which returns an `IDataCommand`.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Appends `LIMIT n [OFFSET m]` only when `$limit > 0` or `$offset > 0`; otherwise returns the SQL unchanged. An offset without a limit emits `LIMIT -1 OFFSET m`, which SQLite accepts as no limit. |
| `createInsertOrIgnoreCommand(array $data)` | `INSERT OR IGNORE INTO t(cols) VALUES (:cols)` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | `INSERT ... ON CONFLICT(pk,...) DO UPDATE SET col = excluded.col, col2 = :_upsert_col2`; `DO NOTHING` when no update part remains |

`createUpsertCommand()` `$updateData` modes:

| `$updateData` | Update clause |
|---|---|
| `null` | every column of `$data` that is not a conflict column, from `excluded.col` |
| `[]` | none; `DO NOTHING` |
| `['a', 'b']` (integer keys) | those columns from `excluded.col` |
| `['a' => 5]` (string keys) | those columns bound to `:_upsert_a` with the given value |
| mixed | integer keys use `excluded`, string keys use bound values |

## Gotchas

- `ON CONFLICT(...)` needs SQLite 3.24 or later and a target that names a unique index or the primary key; `$conflictColumns` defaults to the table's primary keys.
- A limit of `0` with no offset applies no limit; it does not return zero rows.
- No transaction is required (unlike the MERGE-based drivers).

## See Also

- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and upsert resolution helpers
- [TSqliteTableInfo](./TSqliteTableInfo.md) - Creates this builder
- [TSqliteMetaData](./TSqliteMetaData.md) - Introspection that feeds the column objects
