# Data/Common/Pgsql/TPgsqlMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Pgsql](./INDEX.md) / **`TPgsqlMetaData`**

## Class Info
**Location:** `framework/Data/Common/Pgsql/TPgsqlMetaData.php`
**Namespace:** `Prado\Data\Common\Pgsql`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 3.1

## Overview
`TPgsqlMetaData` introspects PostgreSQL tables and views into [`TPgsqlTableInfo`](./TPgsqlTableInfo.md) objects with [`TPgsqlTableColumn`](./TPgsqlTableColumn.md) columns. It is selected for the PDO `pgsql` driver by `TDbDriverCapabilities::getMetaDataClass()`. Table names resolve against a schema: the one in a `schema.table` name, otherwise the `DefaultSchema` property (default `'public'`).

## Introspection

| Information | Source |
|---|---|
| Columns | `pg_catalog.pg_attribute` left-joined to `pg_attrdef` (default expression `adsrc`) and `pg_type`; `format_type()` gives the type string; non-dropped columns with `attnum > 0`, in order |
| Serial detection | `attisserial` (an internally dependent `pg_class` of kind `S`) or a default starting with `nextval(` |
| Primary keys | `pg_index`/`pg_constraint` union query, then `pg_attribute` lookup of the `indkey` numbers |
| Foreign keys | `pg_get_constraintdef()` text of `f` constraints, parsed with a regular expression into `['table' => ..., 'keys' => [col => fkcol]]` |
| View flag | `pg_class.relkind = 'v'` in the schema's namespace |

A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`. `assertIdentifier()` rejects a schema or table name containing a double quote with `TDbException('dbcommon_invalid_identifier_name')`.

## Column Info Built

`processColumn()` fills `ColumnName` (double-quoted), `ColumnId`, `ColumnIndex`, `AllowNull` (not `attnotnull`), `IsPrimaryKey`, `IsForeignKey`, `ColumnSize` (`atttypmod - 4` when positive, or the parenthesized size), `DefaultValue` (the default expression), and `DbType` with the parenthesized part removed. `numeric`, `interval`, and `time*` types put the parenthesized numbers in `NumericPrecision` and `NumericScale`. A serial column gets `SequenceName` (schema-qualified, parsed from `nextval('...')`) and loses its `DefaultValue`. A null `adsrc` is handled with `?? ''` for PHP 8.

## Properties and Quoting

- `DefaultSchema` (`getDefaultSchema()`/`setDefaultSchema()`) - schema used for an unqualified table name; default `'public'`.
- `quoteTableName()`, `quoteColumnName()`, and `quoteColumnAlias()` wrap names in double quotes; a dotted table name is quoted per segment.

## Table Names

`getSchemaTableName()` strips double quotes and splits `schema.table`. An unquoted table name is folded to lower case, as PostgreSQL folds an unquoted identifier, so `Accounts` resolves `accounts`; a name given with double quotes keeps its case. `findTableNames($schema = 'public')` lists `BASE TABLE` rows of `information_schema.tables`; `''` means the default schema. Names from the default schema are returned bare, names from any other schema as `schema.table`.

## Change Log

- 4.3.3 — `createTableInfo()` folds an unquoted table name to lower case, as PostgreSQL does, so a mixed-case name resolves.
- 4.3.3 — `processColumn()` reads a null default expression without a PHP 8 deprecation (#1121).

## See Also

- [TDbMetaData](../TDbMetaData.md) - Base class (caching, quoting contract)
- [TPgsqlTableInfo](./TPgsqlTableInfo.md) - Table info created
- [TPgsqlTableColumn](./TPgsqlTableColumn.md) - Column objects created
