# Data/Common/Mysql/TMysqlMetaData

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [Common](../INDEX.md) / [Mysql](./INDEX.md) / **`TMysqlMetaData`**

## Class Info
**Location:** `framework/Data/Common/Mysql/TMysqlMetaData.php`
**Namespace:** `Prado\Data\Common\Mysql`
**Extends:** [`TDbMetaData`](../TDbMetaData.md)
**Since:** 3.1

## Overview
`TMysqlMetaData` introspects MySQL and MariaDB tables and views into [`TMysqlTableInfo`](./TMysqlTableInfo.md) objects with [`TMysqlTableColumn`](./TMysqlTableColumn.md) columns. It is selected for the PDO `mysql` driver by `TDbDriverCapabilities::getMetaDataClass()`.

## Introspection

| Information | Source |
|---|---|
| Columns | `SHOW FULL FIELDS FROM \`schema\`.\`table\`` (`Field`, `Type`, `Null`, `Key`, `Default`, `Extra`) |
| Primary keys | `SHOW INDEX FROM` rows whose `Key_name` is `PRIMARY` |
| Foreign keys | `INFORMATION_SCHEMA.KEY_COLUMN_USAGE` from server version 5.1.21; older servers parse `SHOW CREATE TABLE` with a regular expression |
| View flag | `SHOW FULL TABLES [FROM schema] LIKE ...` (`Table_type = 'VIEW'`); always false below server version 5.0.1 |
| Stored table-name case | `information_schema.TABLES` case-insensitive match (`resolveTableNameCase()`, @since 4.3.3) |

`createTableInfo()` temporarily switches the connection column case to `Preserved` while it reads the field list and restores it afterward. A table with no columns throws `TDbException('dbmetadata_invalid_table_view')`. Foreign keys are stored as `['keys' => [col => fkcol], 'table' => name]` entries; the column `IsForeignKey` flag comes from them.

## Column Info Built

`processColumn()` fills `ColumnName` (backtick-quoted), `ColumnId`, `ColumnIndex`, `AllowNull`, `AutoIncrement` (`Extra` contains `auto_increment`), `DefaultValue` (omitted when `Default` is the empty string), `IsPrimaryKey`, `IsForeignKey`, and `DbType`. The raw type string is also kept as `ColumnType`, before the parenthesized part is split off:

- `enum`/`set` values go to `DbTypeValues`.
- `decimal`, `dec`, `float`, `double`, `double precision`, and `real` set `NumericPrecision` (and `NumericScale`).
- Every other parenthesized number sets `ColumnSize`.

## Identifier Quoting

`quoteTableName()`, `quoteColumnName()`, and `quoteColumnAlias()` wrap names in backticks. A dotted table name is quoted per segment.

## Table Names

`getSchemaTableName()` strips backticks and splits `database.table`; a segment that contains `/`, `\`, `.`, NUL, or byte `0xFF` throws `TDbException('dbcommon_invalid_identifier_name')`. `findTableNames($schema = '')` runs `SHOW TABLES [FROM schema]`; with a schema, each returned name is prefixed `schema.`.

## Gotchas

- The server version is parsed into a float (`5.1.21` becomes `5.121`) and compared against `5.01` and `5.121`; it is not a general version number.
- A table name is matched case-insensitively against `information_schema` first, so `accounts` finds `Accounts` on a case-sensitive Linux server. The input is used unchanged when nothing matches or the lookup fails.
- `getShowCreateTable()` turns on `PDO::ATTR_EMULATE_PREPARES` on the connection.

## Change Log

- 4.3.3 — `getIsView()` quotes the table name and escapes its `LIKE` wildcards, so only the exact table matches.
- 4.3.3 — `isValidIdentifier()` uses a character class; the alternation treated an unescaped `.` as any character.

## See Also

- [TDbMetaData](../TDbMetaData.md) - Base class (caching, quoting contract)
- [TMysqlTableInfo](./TMysqlTableInfo.md) - Table info created
- [TMysqlTableColumn](./TMysqlTableColumn.md) - Column objects created
