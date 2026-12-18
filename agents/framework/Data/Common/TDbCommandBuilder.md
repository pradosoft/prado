# Data/Common/TDbCommandBuilder

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`TDbCommandBuilder`**

## Class Info
**Location:** `framework/Data/Common/TDbCommandBuilder.php`
**Namespace:** `Prado\Data\Common`
**Extends:** `TComponent`
**Implements:** [`IDbCommandBuilder`](./IDbCommandBuilder.md) (and through it [`IDataCommandBuilder`](./IDataCommandBuilder.md), [`IDataCriteriaBuilder`](./IDataCriteriaBuilder.md))
**Since:** 3.1

## Overview
`TDbCommandBuilder` is the base class for SQL command builders that generate `TDbCommand` objects for CRUD operations on a single database table. Each instance is bound to a `TDbConnection` and a [`TDbTableInfo`](./TDbTableInfo.md); the builder consults the column metadata to quote identifiers correctly and to bind parameter values with the right PDO type. Instances are obtained via `TDbMetaData::createCommandBuilder()` or `TDbTableInfo::createCommandBuilder()`.

## Constructor

```php
new TDbCommandBuilder($connection = null, $tableInfo = null)
```

## Key Methods

```php
// SELECT / COUNT commands; an empty $where omits the WHERE clause, '0' is a condition
$builder->createFindCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1, $select = '*'): TDbCommand
$builder->createCountCommand($where = '1=1', $parameters = [], $ordering = [], $limit = -1, $offset = -1): TDbCommand  // delegates to createFindCommand with 'COUNT(*)'

// INSERT / UPDATE / DELETE commands
$builder->createInsertCommand($data): TDbCommand
$builder->createUpdateCommand($data, $where, $parameters = []): TDbCommand  // binds positionally when $parameters has integer keys
$builder->createDeleteCommand($where, $parameters = []): TDbCommand

// Upsert family (base throws TDbException; drivers override) (@since 4.3.3)
$builder->createInsertOrIgnoreCommand(array $data): IDataCommand
$builder->createUpsertCommand(array $data, ?array $updateData = null, ?array $conflictColumns = null): IDataCommand

// SQL composition helpers
$builder->applyCriterias($sql, $parameters = [], $ordering = [], $limit = -1, $offset = -1): TDbCommand
$builder->applyLimitOffset($sql, $limit = -1, $offset = -1): string   // LIMIT/OFFSET baseline (PgSQL/MySQL/SQLite)
$builder->applyOrdering($sql, $ordering): string
$builder->getSelectFieldList($data = '*'): array
$builder->getSearchExpression($fields, $keywords): string

// Binding and command creation
$builder->createCommand($sql): TDbCommand       // activates the connection first
$builder->bindColumnValues($command, $values)   // named binding with each column's getParamType(); PARAM_NULL for null on nullable columns
$builder->bindArrayValues($command, $values)    // positional (1-based) when any key is an integer, else named; type via getColumnTypeFromValue()
$builder->getLastInsertID(): mixed              // last insert id of the first column with a sequence; null when none

// Rebinding (the ActiveRecord gateway re-points a cached builder)
$builder->setDbConnection($connection); $builder->setTableInfo($tableInfo)

// Static type mapping (@since 4.3.3)
TDbCommandBuilder::getParamType($value): ?int   // gettype() => PARAM_BOOL/INT/STR/NULL, null otherwise
TDbCommandBuilder::getPdoType($value): ?int     // deprecated 4.3.3 — forwards to getParamType()
```

`createFindCommand()` resolves `$select` through `getSelectFieldList()`: a string (`'*'` or comma-separated) is split on commas, trimmed, and not quoted; `null` expands to all quoted column names; an array supports column aliasing, computed expressions (`COUNT(*)`), literal values, and the `'*'` wildcard mixed with explicit columns. `applyCriterias()` is the central assembly method: `applyOrdering()`, then `applyLimitOffset()` (only when limit/offset ≥ 0), then `bindArrayValues()`.

## Upsert / MERGE Support (@since 4.3.3)

`createUpsertCommand()` takes `$updateData` in four forms: `null` (all non-conflict columns from `$data`), a list of column names (values pulled from `$data`), a column → value map (explicit overrides), or a mix. `$conflictColumns` defaults to the table's primary keys (`resolveConflictColumns()`).

MERGE-based drivers (SQL Server, Oracle, DB2, Firebird) reuse the shared `buildMergeStatement($data, $updateData, $conflictColumns, $dualSource, $useAsAlias)` helper, which assembles `MERGE INTO … USING (SELECT …) ON … WHEN MATCHED … WHEN NOT MATCHED …`; an empty `$updateData` array omits the WHEN MATCHED branch (insert-or-ignore semantics) and explicit string-keyed values bind as `:_upsert_<col>`. A column given both as a string-keyed override and as an integer-keyed name uses the override only, so Firebird does not see a repeated column. Drivers tune it via two hooks:

- `processMergeColumn($columnName)` — the `:col AS col` fragment in the USING sub-select (Firebird emits `CAST(:col AS type) AS col`).
- `postProcessMerge($sql)` — post-processes the SQL before command creation (SQL Server appends `;`).

| Driver | `$dualSource` | `$useAsAlias` |
|---|---|---|
| [`TSqlSrvCommandBuilder`](./SqlSrv/TSqlSrvCommandBuilder.md) | `''` | true |
| [`TOracleCommandBuilder`](./Oracle/TOracleCommandBuilder.md) | `FROM DUAL` | false |
| [`TIbmCommandBuilder`](./Ibm/TIbmCommandBuilder.md) | `FROM SYSIBM.SYSDUMMY1` | true |
| [`TFirebirdCommandBuilder`](./Firebird/TFirebirdCommandBuilder.md) | `FROM RDB$DATABASE` | false |

MySQL, PostgreSQL, and SQLite do not use the MERGE helper: [`TMysqlCommandBuilder`](./Mysql/TMysqlCommandBuilder.md) emits `INSERT IGNORE` / `ON DUPLICATE KEY UPDATE`, and [`TPgsqlCommandBuilder`](./Pgsql/TPgsqlCommandBuilder.md) and [`TSqliteCommandBuilder`](./Sqlite/TSqliteCommandBuilder.md) emit `ON CONFLICT`.

MERGE-based upserts require an active transaction — `assertActiveTransaction()` throws `TDbException('dbcommandbuilder_upsert_requires_transaction')` otherwise.

## Search Expression

`getSearchExpression($fields, $keywords)` ORs one `LIKE` condition group per column; each group ANDs one condition per whitespace-separated keyword. `getSearchPattern($word)` quotes `%word%` and appends `ESCAPE '\'` (`SEARCH_ESCAPE_CHAR`, @since 4.3.3), after `escapeSearchWord()` prefixes `%`, `_`, and `\` in the keyword with the escape character, so a keyword's wildcards match literally on every driver. `TPgsqlCommandBuilder` uses the same pattern with `ILIKE`.

## Index Condition (@since 4.3.3)

`getIndexCondition($fields, $values, $table = null)` builds the condition that `createIndexCriteria()`, `createIndexedFindCommand()`, and `TDataGatewayCommand::getIndexKeyCondition()` use for key lookups. `$table` defaults to the builder's table. The values of each row pair with `$fields` by position.

| Input | Condition |
|---|---|
| no values | `1=0` |
| one field | `t.a IN ('1', '2')` |
| several fields, one row | `(t.a = '1' AND t.b = 'x')` |
| several fields, several rows | `((t.a = '1' AND t.b = 'x') OR (t.a = '2' AND t.b = 'y'))` |

- `1=0` is the false predicate; Oracle, SQL Server, Firebird, and DB2 reject a bare `FALSE`.
- Several fields use equalities. SQL Server and DB2 reject the row-value `(t.a, t.b) IN ((...))` form, and MySQL does not use an index for it in `DELETE` and `UPDATE` (issue #129).
- The outer parentheses keep the `OR` intact when a caller appends the condition after `AND`.

## Criteria-Based Factories (@since 4.3.3, from `IDataCriteriaBuilder`)

```php
$builder->createFindCommandFromCriteria(IDataCriteria $criteria): TDbCommand
$builder->createCountCommandFromCriteria(IDataCriteria $criteria): TDbCommand
$builder->createUpdateCommandFromCriteria(array $data, IDataCriteria $criteria): TDbCommand
$builder->createDeleteCommandFromCriteria(IDataCriteria $criteria): TDbCommand
$builder->createPrimaryKeyCriteria($keyValues): TSqlCriteria   // throws TDbException('dbtablegateway_no_primary_key_found') when no PK
$builder->createIndexCriteria(array $fields, array $values): TSqlCriteria
$builder->createIndexedFindCommand(IDataCriteria $criteria, array $fields, array $values): TDbCommand
$builder->tableExists(): bool                                  // probes 'SELECT * FROM table WHERE 0=1' and catches TDbException
```

`getCriteriaCondition()` defaults to `'1=1'` for non-SQL criteria or empty conditions; `quoteTuple()` quotes (possibly nested) value tuples through the connection's quote function.

## Properties

- `DbConnection` - The database connection
- `TableInfo` - The [`TDbTableInfo`](./TDbTableInfo.md) for the table; null until assigned

## See Also

- [IDbCommandBuilder](./IDbCommandBuilder.md) - SQL composition sub-interface implemented by this class
- [IDataCommandBuilder](./IDataCommandBuilder.md) - Driver-agnostic CRUD contract
- [TDbTableInfo](./TDbTableInfo.md) - Table metadata
- [TDbConnection](../TDbConnection.md) - Database connection
- [TDbMetaData](./TDbMetaData.md) - Factory that creates builders

## Change Log

- 4.3.3 — `createFindCommand()`, `createUpdateCommand()`, and `createDeleteCommand()` treat a `'0'` condition as a WHERE clause; it was dropped and update/delete hit every row (#1568).
- 4.3.3 — `createInsertOrIgnoreCommand()`, `createUpsertCommand()`, and `buildMergeStatement()` return `IDataCommand` so a builder on a non-PDO connection no longer throws `TypeError` (#1513).
- 4.3.3 — Composite-key lookups match an `OR` of `AND`-joined equalities in place of the row-value `IN`; no values gives `1=0` in place of `FALSE` (#129).
