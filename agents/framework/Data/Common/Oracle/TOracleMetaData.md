# Data/Common/Oracle/TOracleMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Oracle](./INDEX.md) / **`TOracleMetaData`**

## Class Info
**Location:** `framework/Data/Common/Oracle/TOracleMetaData.php`
**Namespace:** `Prado\Data\Common\Oracle`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 3.1

## Overview
`TOracleMetaData` introspects Oracle tables and views into [`TOracleTableInfo`](./TOracleTableInfo.md) objects with [`TOracleTableColumn`](./TOracleTableColumn.md) columns. It is selected for the PDO `oci` driver by `TDbDriverCapabilities::getMetaDataClass()`. Table names resolve against an owner: the one in a `schema.table` name, otherwise the `DefaultSchema` property.

## Introspection

| Information | Source |
|---|---|
| Columns | `ALL_TAB_COLUMNS` (`COLUMN_ID`, lower-cased `COLUMN_NAME`, `DATA_TYPE` with `NUMBER(precision,scale)`, `DATA_LENGTH`, `NULLABLE`, `DATA_DEFAULT`) for the owner and table |
| Primary and foreign keys | `ALL_CONSTRAINTS` joined to `ALL_CONS_COLUMNS` for constraint types `P` and `R` |
| View flag | `ALL_OBJECTS.OBJECT_TYPE = 'VIEW'` |

The dictionary views store unquoted identifiers in upper case, so the SQL uses the upper-cased owner and table while `TableInfo` keeps the case the caller passed. The metadata sets `PDO::ATTR_CASE` to `CASE_LOWER` on the connection. A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`; `assertIdentifier()` rejects a name with a double quote.

## Column Info Built

`processColumn()` fills `ColumnName` and `ColumnId` (both the lower-cased name, with no quoting), `ColumnIndex`, `AllowNull`, `IsPrimaryKey`, `IsForeignKey`, `ColumnSize` (`DATA_LENGTH` when positive), `DefaultValue` (`DATA_DEFAULT` when `DEFAULT_LENGTH` is set), and `DbType` without its parenthesized part:

- `NUMBER(10,0)` becomes `NUMBER` with `NumericPrecision` 10 and `NumericScale` 0; an unconstrained `NUMBER` arrives as `NUMBER(,)` and leaves both unset.
- `VARCHAR2(40)` reports `ColumnSize` 40.
- `TIMESTAMP(6) WITH TIME ZONE` becomes `TIMESTAMP WITH TIME ZONE`.

Sequence detection is not implemented (`SequenceName` is never set), so Oracle sequences or identity columns must be handled by the application. The foreign key list is a flat list of lower-cased column names, not the `['table' => ..., 'keys' => [...]]` tuples of the other drivers.

## Properties and Quoting

- `DefaultSchema` (`getDefaultSchema()`/`setDefaultSchema()`) - owner used for an unqualified table name. Unset, it resolves lazily to the lower-cased result of `SELECT USER FROM DUAL`, and to `'system'` when that query fails. Call `setDefaultSchema()` before any lookup to override it.
- The class does not override the quoting helpers, so `quoteTableName()`, `quoteColumnName()`, and `quoteColumnAlias()` return the name without delimiters (embedded quote characters are stripped).

## Table Names

`findTableNames($schema = '')` reads `user_tables` for `''`, otherwise `ALL_OBJECTS` tables of that owner. Names of the default schema (or of `''`) are returned bare, names of any other owner as `owner.table`.

## Change Log

- 4.3.3 — `getDefaultSchema()` resolves the connected user instead of the hardcoded `'system'`.
- 4.3.3 — `getIsView()` compares `OBJECT_TYPE` with `'VIEW'` as a string.
- 4.3.3 — An unconstrained `NUMBER` leaves precision and scale unset; the parenthesized part could be empty.
- 4.3.3 — `findTableNames()` binds the schema with `bindValue()`.

## See Also

- [TDbMetaData](../TDbMetaData.md) - Base class
- [TOracleTableInfo](./TOracleTableInfo.md) - Table info created
- [TOracleTableColumn](./TOracleTableColumn.md) - Column objects created
