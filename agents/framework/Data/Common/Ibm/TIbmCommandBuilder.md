# Data/Common/Ibm/TIbmCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Ibm](./INDEX.md) / **`TIbmCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Ibm/TIbmCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Ibm`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 4.3.3

## Overview
`TIbmCommandBuilder` is the IBM DB2 command builder returned by [`TIbmTableInfo::createCommandBuilder()`](./TIbmTableInfo.md). DB2 has no `LIMIT`/`OFFSET`, no `INSERT IGNORE` or `ON CONFLICT`, so the class overrides paging and the last-insert-id lookup, and builds the upsert family from the shared `MERGE` helper. The upsert factories return an `IDataCommand`.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Returns the SQL unchanged when the limit is negative and the offset is 0 or negative. Limit only (or offset 0 with a limit): appends ` FETCH FIRST n ROWS ONLY`. Offset and limit: appends ` OFFSET m ROWS FETCH NEXT n ROWS ONLY` (DB2 LUW 11.1+). Positive offset without a limit: `rewriteLimitOffsetSql()` wraps the query in a `ROW_NUMBER() OVER()` subquery filtered with `prado_rownum BETWEEN offset+1 AND offset+limit`. |
| `getLastInsertID()` | For a table with an identity column (`hasSequence()`), runs `SELECT IDENTITY_VAL_LOCAL() FROM SYSIBM.SYSDUMMY1` and returns the value as an integer; null without an identity column or value. |
| `createInsertOrIgnoreCommand(array $data)` | `MERGE INTO t AS t USING (SELECT :c AS c ... FROM SYSIBM.SYSDUMMY1) AS s ON (...) WHEN NOT MATCHED THEN INSERT ...` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | The same `MERGE` plus a `WHEN MATCHED THEN UPDATE SET` branch |

Both upsert factories call `assertActiveTransaction()` first and pass `'FROM SYSIBM.SYSDUMMY1'` and `true` (emit `AS` for the table and source aliases) to `buildMergeStatement()`. The conflict columns default to the table's primary keys. See [`TDbCommandBuilder`](../TDbCommandBuilder.md) for the `$updateData` modes and the `:_upsert_<col>` bindings.

## Gotchas

- Native `OFFSET ... FETCH NEXT` avoids the `ROW_NUMBER()` subquery, whose extra `prado_rownum` column leaks into the result; only the positive-offset-without-limit form still uses it.
- `IDENTITY_VAL_LOCAL()` is session scoped and meaningful only after an insert on the same connection.
- The upsert factories throw `TDbException('dbcommandbuilder_upsert_requires_transaction')` without an active transaction.

## See Also

- [TIbmTableInfo](./TIbmTableInfo.md) - Creates instances of this builder
- [TIbmTableColumn](./TIbmTableColumn.md) - `hasSequence()` identifies identity columns
- [TIbmMetaData](./TIbmMetaData.md) - Introspection that feeds the column objects
- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and MERGE helper

## Change Log

- 4.3.3 — `applyLimitOffset()` leaves the SQL unchanged for an offset of 0 without a limit; it added a `ROW_NUMBER()` subquery and its `prado_rownum` column.
