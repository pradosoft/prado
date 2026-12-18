# Data/Common/Firebird/TFirebirdMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Firebird](./INDEX.md) / **`TFirebirdMetaData`**

## Class Info
**Location:** `framework/Data/Common/Firebird/TFirebirdMetaData.php`
**Namespace:** `Prado\Data\Common\Firebird`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 4.3.3

## Overview
`TFirebirdMetaData` introspects Firebird tables and views from the `RDB$` system tables into [`TFirebirdTableInfo`](./TFirebirdTableInfo.md) objects with [`TFirebirdTableColumn`](./TFirebirdTableColumn.md) columns. It is selected for the PDO `firebird` and `interbase` drivers by `TDbDriverCapabilities::getMetaDataClass()`. It requires the `pdo_firebird` extension and is tested against Firebird 2.5+.

Firebird has **no schema namespace**; `getSchemaTableName()` strips double quotes and returns `[null, $uppercasedTableName]`. Unquoted identifiers are stored in upper case, so the class upper-cases the table name for the system-table queries; column ids and key column names are returned lower-cased.

## Introspection

| Information | Source |
|---|---|
| Columns | `RDB$RELATION_FIELDS` joined to `RDB$FIELDS` (position, name, type code, length, precision, scale, sub-type, null flag, default source, identity type) |
| Primary keys | `RDB$RELATION_CONSTRAINTS` (`PRIMARY KEY`) joined to `RDB$INDEX_SEGMENTS`, in field order |
| Foreign keys | `RDB$REF_CONSTRAINTS` and the referenced constraint's index segments, as `['table' => ..., 'keys' => [col => refcol]]` with lower-cased names |
| View flag | `RDB$RELATIONS.RDB$VIEW_BLR IS NOT NULL` |

A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`.

## Column Info Built

`processColumn()` fills `ColumnId` (lower-cased), `ColumnName` (`"UPPER"`, double-quoted), `ColumnIndex`, `AllowNull` (no `NULL_FLAG`), `AutoIncrement` (`IDENTITY_TYPE` not null: 0 `ALWAYS`, 1 `BY DEFAULT`; Firebird 3+), `DefaultValue` (the default source without its leading `DEFAULT`), `IsPrimaryKey`, `IsForeignKey`, and `DbType`. For `DECIMAL`, `NUMERIC`, `DECFLOAT(16)`, `DECFLOAT(34)`, `FLOAT`, and `DOUBLE PRECISION`, a positive precision becomes `NumericPrecision` and a negative scale becomes `NumericScale` as its absolute value; any other type with a positive length gets `ColumnSize`.

## RDB$FIELD_TYPE Code Mapping

The following type codes are mapped to SQL type names:

| Code | SQL Type | Notes |
|------|----------|-------|
| 7 | `SMALLINT` | |
| 8 | `INTEGER` | |
| 10 | `FLOAT` | |
| 12 | `DATE` | |
| 13 | `TIME` | |
| 14 | `CHAR` | |
| 16 | `BIGINT` | |
| 23 | `BOOLEAN` | Firebird 3+ |
| 24 | `DECFLOAT(16)` | Firebird 4+ |
| 25 | `DECFLOAT(34)` | Firebird 4+ |
| 26 | `INT128` | Firebird 4+ |
| 27 | `DOUBLE PRECISION` | |
| 28 | `TIME WITH TIME ZONE` | Firebird 4+ |
| 29 | `TIMESTAMP WITH TIME ZONE` | Firebird 4+ |
| 35 | `TIMESTAMP` | |
| 37 | `VARCHAR` | |
| 261 | `BLOB` / `TEXT` | sub-type 1 → `TEXT`, sub-type 0 → binary `BLOB` |

An unmapped code yields `UNKNOWN(<code>)`.

## Methods

| Method | Description |
|--------|-------------|
| `createTableInfo($table)` | Builds a [`TFirebirdTableInfo`](./TFirebirdTableInfo.md) from the queries above. |
| `findTableNames($schema = '')` | Lower-cased names of user tables (`RDB$SYSTEM_FLAG = 0`, views excluded). `$schema` is ignored. |
| `getConstraintKeys($tableName)` | Returns `[$primary, $foreign]`. |
| `quoteTableName($name)`, `quoteColumnName($name)`, `quoteColumnAlias($name)` | Wrap the name in double quotes; a dotted table name is quoted per segment. The name's case is kept: the metadata does not upper-case it. |

## See Also

- [TFirebirdTableInfo](./TFirebirdTableInfo.md) - Table metadata container
- [TFirebirdTableColumn](./TFirebirdTableColumn.md) - Column metadata
- [TFirebirdCommandBuilder](./TFirebirdCommandBuilder.md) - Query builder
- [TDbMetaData](../TDbMetaData.md) - Base class
