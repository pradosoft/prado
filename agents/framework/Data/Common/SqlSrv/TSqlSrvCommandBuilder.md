# Data/Common/SqlSrv/TSqlSrvCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [SqlSrv](./INDEX.md) / **`TSqlSrvCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/SqlSrv/TSqlSrvCommandBuilder.php`
**Namespace:** `Prado\Data\Common\SqlSrv`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 4.3.3 (replaces the removed `Mssql` classes)

## Overview
`TSqlSrvCommandBuilder` is the SQL Server command builder returned by [`TSqlSrvTableInfo::createCommandBuilder()`](./TSqlSrvTableInfo.md). It overrides paging and the last-insert-id lookup, and builds the upsert family from the shared `MERGE` helper. The upsert factories return an `IDataCommand`.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Limit only (`$limit > 0`, `$offset <= 0`): rewrites the leading `SELECT [DISTINCT]` to `SELECT [DISTINCT] TOP n` unless the query already has `TOP (`. With `$offset > 0`: appends `OFFSET m ROWS [FETCH NEXT n ROWS ONLY]` (SQL Server 2012+), adding `ORDER BY (SELECT NULL)` first when the SQL has no `ORDER BY`. Otherwise returns the SQL unchanged. |
| `getLastInsertID()` | For a table with an identity column (`hasSequence()`), runs `SELECT @@Identity` and returns it as an integer; null without an identity column. |
| `createInsertOrIgnoreCommand(array $data)` | `MERGE INTO t AS t USING (SELECT :c AS c ...) AS s ON (...) WHEN NOT MATCHED THEN INSERT ...;` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | The same `MERGE` plus a `WHEN MATCHED THEN UPDATE SET` branch |
| `postProcessMerge($sql)` | Appends the `;` SQL Server requires at the end of a `MERGE`. |

Both upsert factories call `assertActiveTransaction()` first and pass an empty dual source (SQL Server needs none) and `true` (emit `AS` for the table and source aliases) to `buildMergeStatement()`. The conflict columns default to the table's primary keys. See [`TDbCommandBuilder`](../TDbCommandBuilder.md) for the `$updateData` modes and the `:_upsert_<col>` bindings.

## Gotchas

- `@@Identity` reports the last identity of the session in any scope, so a trigger that inserts into another identity table changes the result; it is not `SCOPE_IDENTITY()`.
- The legacy helpers `rewriteLimitOffsetSql()`, `findOrdering()`, `joinOrdering()`, and `reverseDirection()` (a `TOP`/reverse-order rewrite for servers before 2012) remain but `applyLimitOffset()` no longer calls them.
- The upsert factories throw `TDbException('dbcommandbuilder_upsert_requires_transaction')` without an active transaction.

## See Also

- [TSqlSrvTableInfo](./TSqlSrvTableInfo.md) - Creates instances of this builder
- [TSqlSrvTableColumn](./TSqlSrvTableColumn.md) - `hasSequence()` identifies identity columns
- [TSqlSrvMetaData](./TSqlSrvMetaData.md) - Introspection that feeds the column objects
- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and MERGE helper
