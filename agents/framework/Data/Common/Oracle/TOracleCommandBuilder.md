# Data/Common/Oracle/TOracleCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Oracle](./INDEX.md) / **`TOracleCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Oracle/TOracleCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Oracle`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 3.1

## Overview
`TOracleCommandBuilder` is the Oracle command builder returned by [`TOracleTableInfo::createCommandBuilder()`](./TOracleTableInfo.md). Oracle has no `LIMIT`, `INSERT IGNORE`, or `ON CONFLICT`, so it overrides paging and builds the upsert family (@since 4.3.3, returning `IDataCommand`) from the shared `MERGE` helper. Commands created on a `pdo_oci` connection are [`TOracleDbCommand`](./TOracleDbCommand.md) objects.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Returns the SQL unchanged when both `$limit` and `$offset` are 0 or less. With a table: wraps the query in a `ROW_NUMBER() OVER (ORDER BY ...)` sub-select (column `pradoNUMLIN`, alias `nn`) and keeps `pradoNUMLIN >= offset` and, with a limit, `< offset + limit`; the `ORDER BY` of the original SQL is reused, otherwise `ROWNUM`. Without a table name (a mapped query with skip/max, where `getTableInfo()` is an empty stub): appends `OFFSET n ROWS` and `FETCH NEXT n ROWS ONLY` (Oracle 12c+). |
| `getSearchExpression($fields, $keywords)` | Searches only text-like columns (`character varying`, `varchar2`, `character`, `char`, `text`; `isSearchableColumn()`); other fields are dropped. The condition is the base `LIKE` with `ESCAPE '\'`. |
| `createInsertOrIgnoreCommand(array $data)` | `MERGE INTO t t USING (SELECT :c AS c ... FROM DUAL) s ON (...) WHEN NOT MATCHED THEN INSERT ...` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | The same `MERGE` plus a `WHEN MATCHED THEN UPDATE SET` branch |

Both upsert factories call `assertActiveTransaction()` first and pass `'FROM DUAL'` and no `AS` for the table and source aliases to `buildMergeStatement()`; the conflict columns default to the table's primary keys. See [`TDbCommandBuilder`](../TDbCommandBuilder.md) for the `$updateData` modes and the `:_upsert_<col>` bindings.

`findClause($sql, $keyword)` locates `SELECT`, `FROM`, `WHERE`, and `ORDER BY` outside quoted literals and identifiers, so `applyLimitOffset()` does not split on a keyword inside a string.

## Gotchas

- The upsert factories throw `TDbException('dbcommandbuilder_upsert_requires_transaction')` without an active transaction.
- Paging rewrites the select list from the table's column names (lower-cased, quotes removed), so it expects a plain `SELECT ... FROM table` shape; an unrelated query needs the table-less `OFFSET`/`FETCH` form.

## Change Log

- 4.3.3 — `applyLimitOffset()` finds `SELECT`, `FROM`, `WHERE`, and `ORDER BY` as whole words outside quoted text, reads the WHERE clause up to `ORDER BY`, and bounds an unset offset or limit correctly.

## See Also

- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and MERGE helper
- [TOracleTableInfo](./TOracleTableInfo.md) - Creates this builder
- [TOracleDbCommand](./TOracleDbCommand.md) - Command class used on `pdo_oci`
- [TOracleMetaData](./TOracleMetaData.md) - Introspection that feeds the column objects
