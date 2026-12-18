# Data/Common/Pgsql/TPgsqlCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Pgsql](./INDEX.md) / **`TPgsqlCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Pgsql/TPgsqlCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Pgsql`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 3.1

## Overview
`TPgsqlCommandBuilder` is the PostgreSQL command builder returned by [`TPgsqlTableInfo::createCommandBuilder()`](./TPgsqlTableInfo.md). The base class already emits PostgreSQL-compatible `LIMIT`/`OFFSET`; the overrides cover case-insensitive search and the upsert family (@since 4.3.3). Upsert factories return an `IDataCommand`.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `getSearchExpression($fields, $keywords)` | Searches only text-like columns (`character varying`, `varchar`, `character`, `char`, `text`; `isSearchableColumn()`); other fields are dropped before the base class builds the condition. |
| `getSearchCondition($column, $words)` | Uses `ILIKE` with the shared escaped pattern and `ESCAPE '\'` clause of `getSearchPattern()`. |
| `createInsertOrIgnoreCommand(array $data)` | `INSERT INTO t(cols) VALUES (:cols) ON CONFLICT DO NOTHING` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | `INSERT ... ON CONFLICT (pk,...) DO UPDATE SET col = EXCLUDED.col, col2 = :_upsert_col2`; `DO NOTHING` when no update part remains |

`createUpsertCommand()` `$updateData` modes:

| `$updateData` | Update clause |
|---|---|
| `null` | every column of `$data` that is not a conflict column, from `EXCLUDED.col` |
| `[]` | none; `DO NOTHING` |
| `['a', 'b']` (integer keys) | those columns from `EXCLUDED.col` |
| `['a' => 5]` (string keys) | those columns bound to `:_upsert_a` with the given value |
| mixed | integer keys use `EXCLUDED`, string keys use bound values |

## Gotchas

- `$conflictColumns` defaults to the table's primary keys and is emitted as the `ON CONFLICT (...)` target, so it must name a unique index or constraint; `createInsertOrIgnoreCommand()` has no target and ignores any conflict.
- No transaction is required (unlike the MERGE-based drivers).
- Identifiers in the generated SQL are double-quoted by the column objects, but `TPgsqlTableInfo::getTableFullName()` is not quoted.

## Change Log

- 4.3.3 — `getSearchCondition()` escapes the `LIKE` wildcards of a keyword and states the `ESCAPE` character.

## See Also

- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class, upsert resolution helpers, search pattern
- [TPgsqlTableInfo](./TPgsqlTableInfo.md) - Creates this builder
- [TPgsqlMetaData](./TPgsqlMetaData.md) - Introspection that feeds the column objects
