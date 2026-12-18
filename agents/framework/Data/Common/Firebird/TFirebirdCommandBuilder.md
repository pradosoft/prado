# Data/Common/Firebird/TFirebirdCommandBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Firebird](./INDEX.md) / **`TFirebirdCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/Firebird/TFirebirdCommandBuilder.php`
**Namespace:** `Prado\Data\Common\Firebird`
**Extends:** [`TDbCommandBuilder`](../TDbCommandBuilder.md)
**Since:** 4.3.3

## Overview
`TFirebirdCommandBuilder` is the Firebird command builder returned by [`TFirebirdTableInfo::createCommandBuilder()`](./TFirebirdTableInfo.md). Firebird has no trailing `LIMIT`/`OFFSET`, no last-insert-id function, and no `INSERT IGNORE` or `ON CONFLICT`, so the class overrides paging, the insert and last-id pair, and builds the upsert family from the shared `MERGE` helper. The upsert factories return an `IDataCommand`.

## Dialect Overrides

| Method | Behavior |
|---|---|
| `applyLimitOffset($sql, $limit = -1, $offset = -1)` | Returns the SQL unchanged when both are negative; otherwise inserts `FIRST n` and/or `SKIP m` after the leading `SELECT` (or `SELECT DISTINCT`): `SELECT FIRST 10 SKIP 20 * FROM t`. |
| `createInsertCommand($data)` | Standard insert; for a table with an identity column the statement ends in `RETURNING <identity column>` (@since 4.3.3). |
| `getLastInsertID()` | Returns the identity value of the last insert command this builder created, read once from the `RETURNING` row of its executed statement; null without an identity column or before that insert has run. |
| `createInsertOrIgnoreCommand(array $data)` | `MERGE ... USING (SELECT CAST(:c AS type) AS c ... FROM RDB$DATABASE) s ON (...) WHEN NOT MATCHED THEN INSERT ...` |
| `createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null)` | The same `MERGE` plus a `WHEN MATCHED THEN UPDATE SET` branch |
| `processMergeColumn($columnName)` | Emits `CAST(:col AS type) AS col`; Firebird needs a typed parameter in the `USING` select. |

Both upsert factories call `assertActiveTransaction()` and `clearInsertIdentity()`, then pass `'FROM RDB$DATABASE'` and no `AS` for the table and source aliases to `buildMergeStatement()`. The conflict columns default to the table's primary keys. See [`TDbCommandBuilder`](../TDbCommandBuilder.md) for the `$updateData` modes and the `:_upsert_<col>` bindings.

`getFirebirdCastType()` (private) derives the `CAST` type from the column: `VARCHAR(n)`/`CHAR(n)` with a size, `DECIMAL(p[,s])`/`NUMERIC(p[,s])` with a precision, otherwise the upper-cased `DbType`.

## Gotchas

- The identity value is read from the executed insert statement: `getLastInsertID()` is valid only after the command from `createInsertCommand()` has run, and a new insert or MERGE command on the same builder clears it (`clearInsertIdentity()`). MERGE commands carry no `RETURNING` row, so their last insert id is null.
- Firebird 2.x generator sequences are not reported; query the generator directly. Identity columns require Firebird 3+.
- The upsert factories throw `TDbException('dbcommandbuilder_upsert_requires_transaction')` without an active transaction.
- `getIdentityColumn()` (@since 4.3.3) returns the first column whose `hasSequence()` is true.

## Change Log

- 4.3.3 — `getLastInsertID()` reads the identity from the `INSERT ... RETURNING` row; the previous `RDB$GET_CONTEXT('SYSTEM', 'LAST_INSERT_ID')` query is not a Firebird function.

## See Also

- [TFirebirdTableInfo](./TFirebirdTableInfo.md) - Creates instances of this builder
- [TFirebirdTableColumn](./TFirebirdTableColumn.md) - `hasSequence()` identifies the identity column
- [TFirebirdMetaData](./TFirebirdMetaData.md) - Introspection that feeds the column objects
- [TDbCommandBuilder](../TDbCommandBuilder.md) - Base class and MERGE helper
