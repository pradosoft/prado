# Data/DataGateway/TTableGateway

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`TTableGateway`**

## Class Info
**Location:** `framework/Data/DataGateway/TTableGateway.php`
**Namespace:** `Prado\Data\DataGateway`
**Extends:** [`TComponent`](../../TComponent.md)

## Overview
`TTableGateway` is a stateless gateway to one table or view: find, insert, update, and delete methods that map their arguments to SQL and run it on an [`IDataConnection`](../IDataConnection.md). It keeps no row data and no object identity; every call goes to the database. Use [`TActiveRecord`](../ActiveRecord/INDEX.md) when identity or relations are needed.

It composes a [`TDataGatewayCommand`](./TDataGatewayCommand.md) around the table's command builder (`IDataMetaData::createCommandBuilder($table)` for a name, `IDataTableInfo::createCommandBuilder($conn)` for a table-info argument) and forwards that command's `OnCreateCommand` / `OnExecuteCommand` events as its own. [`TDbPropertiesTrait::getTableGateway()`](../TDbPropertiesTrait.md) hands out cached instances.

```php
$conn = new TDbConnection('pgsql:host=localhost;dbname=test', 'user', 'pass');
$conn->Active = true;
$table = new TTableGateway('address', $conn);      // or new TTableGateway($tableInfo, $conn)

$id  = $table->insert(['name' => 'wei', 'phone' => '111111']);
$row = $table->findByPk($id);
$rows = $table->findAll()->readAll();               // TDbDataReader
$table->update(['name' => 'New'], 'id = ?', $id);
$table->deleteByPk($id);
$table->deleteAll('age > ? AND status = ?', 25, 'inactive');
```

The constructor throws `dbtablegateway_invalid_table_info` when its first argument is neither a string nor an `IDataTableInfo`.

## Criteria and Parameter Forms

Every method taking `$criteria, $parameters` accepts a SQL condition string, a [`TSqlCriteria`](./TSqlCriteria.md), or any [`IDataCriteria`](./IDataCriteria.md) (second argument then ignored). Parameters can be given as:

```php
$table->find('username = :name AND password = :pass', [':name' => $n, ':pass' => $p]); // named array
$table->find('username = ? AND password = ?', [$n, $p]);                               // positional array
$table->find('username = ? AND password = ?', $n, $p);                                 // varargs
```

Passing `null` as the second argument sets the first SQL parameter to `null`; it does not mean "no parameters" (use `[]` or omit). Invalid criteria throw `dbtablegateway_invalid_criteria`. `getCriteria()` (protected) does the normalization.

## Methods

| Method | Returns | Description |
|--------|---------|-------------|
| `find($criteria, $parameters = [])` | `array\|false` | First matching row. |
| `findAll($criteria = null, $parameters = [])` | `TDbDataReader` | All matching rows; `null` criteria selects every row. |
| `findByPk($keys)` | `?array` | One row by primary key; extra arguments are taken as a key list/tuple. `null` gives `null`. |
| `findAllByPks($keys)` | `TDbDataReader` | Rows by several keys; composite keys as arrays of tuples. |
| `findBySql($sql, $parameters = [])` | `array\|false` | First row of arbitrary SQL (criteria `Condition` is the SQL; ordering/limit applied). |
| `findAllBySql($sql, $parameters = [])` | `TDbDataReader` | All rows of arbitrary SQL. |
| `count($criteria = null, $parameters = [])` | `int` | Number of matching rows. |
| `insert(array $data)` | `mixed` | Last insert ID when a column has a serial/sequence, else `true`; `false` when no row was affected. |
| `insertOrIgnore(array $data): mixed` | `mixed` | Insert, silently ignoring a duplicate-key conflict (ID, `true` on ignore, `false` on failure). @since 4.3.3 |
| `upsert(array $data, ?array $updateData = null, ?array $conflictColumns = null): mixed` | `mixed` | Insert or update on conflict. `$conflictColumns` null = primary key. `$updateData`: null = all non-PK columns of `$data`; integer keys = those columns taken from `$data`; string keys = explicit override values; mixed allowed. @since 4.3.3 |
| `update(array $data, $criteria, $parameters = [])` | `int` | Rows updated. Keys of `$data` are column names. |
| `deleteAll($criteria, $parameters = [])` | `int` | Rows deleted by condition. |
| `deleteByPk($keys)` / `deleteAllByPks($keys)` | `int` | Rows deleted by primary key(s); the second is an alias. |
| `getLastInsertId()` | `mixed` | Last insert ID of the first sequence/serial column, `null` if none. |
| `getTableInfo()` / `getTableName()` | `IDataTableInfo` / `string` | Schema info of the managed table. |
| `getTableExists(): bool` | `bool` | Probes with `SELECT * FROM {table} WHERE 0=1`; a missing or inaccessible table (the `TDbException` from the failed query) gives `false`. Works on every driver, and detects a table dropped after the gateway was built. @since 4.3.3 |
| `getDbConnection()` | `IDataConnection` | The connection. |

There are no `findCount()`, `delete()`, or `updateByPk()` methods on the gateway (the last exists on `TDataGatewayCommand`); use `count()`, `deleteAll()`, and `update()` with a primary-key condition.

### Dynamic finders

`__call()` turns method names into conditions on column names joined by `And` / `Or` (case-insensitive, optional `_` separators):

```php
$table->findByName($name);                              // find('Name = ?', $name)
$table->findByUsernameAndPassword($u, $p);              // also findBy_Username_And_Password
$table->findAllByAge($age);                             // findAll('Age = ?', $age)
$table->deleteByName($name);                            // deleteAll('Name = ?', $name)
```

Prefixes: `findBy` (one row), `findAllBy` (reader), `deleteBy` / `deleteAllBy` (delete). The whole condition must parse into known column names joined by `And`/`Or`; otherwise `dbtablegateway_mismatch_column_name`, and too few arguments give `dbtablegateway_mismatch_args_exception`. Other method names go to `TComponent::__call()` (behaviors, then unknown-method exception).

## Events

| Event | Parameter | Raised |
|-------|-----------|--------|
| `OnCreateCommand` | [`TDataGatewayEventParameter`](./TDataGatewayEventParameter.md) | after the command is built and its parameters are bound, before execution |
| `OnExecuteCommand` | [`TDataGatewayResultEventParameter`](./TDataGatewayResultEventParameter.md) | after execution; the handler may replace the `Result` |

```php
$table->OnCreateCommand[] = 'log_it';                 // any PHP callable
$table->OnExecuteCommand[] = [$obj, 'method_name'];
function log_it($sender, $param) { var_dump($param->getCommand()->getText()); }
```

`getCommand()->getText()` exists only on an [`IDbCommand`](../IDbCommand.md); a handler that must stay driver-agnostic type-hints [`IDataCommand`](../IDataCommand.md). See [`TDataGatewayCommand`](./TDataGatewayCommand.md) for which operations raise `OnExecuteCommand`.

## Patterns & Gotchas

- **Always parameterize** — never interpolate user input into the condition string.
- **Readers are forward-only** — `findAll()`/`findAllBySql()` return a [`TDbDataReader`](../TDbDataReader.md); iterate once or call `readAll()`.
- **Composite keys** — `findByPk(['a', 'b'])`/`findByPk($a, $b)` take values in primary-key column order; several tuples go in an array of arrays. A table without a primary key throws `dbtablegateway_no_primary_key_found`.
- **`OnCreateCommand`** is the hook for query logging, tenant scoping, or debugging; attach before the first call.
- **Non-SQL drivers** work by passing an `IDataConnection` whose metadata returns a driver command builder; `insert*`/`upsert` only call `prepare()` on an `IDbCommand`.

## Change Log

- 4.3.3 — Dynamic finders throw `dbtablegateway_mismatch_column_name` for a condition that is not column names joined by And/Or (previously text matching no column was ignored, so `deleteByFooAndName()` deleted by name alone), and a dynamic finder with no column name throws `TDbException` (a string-offset warning was raised).
- 4.3.3 — Accepts any `IDataCriteria`; it threw `dbtablegateway_invalid_criteria` for the criteria of a non-SQL driver.

## See Also

- [`TDataGatewayCommand`](./TDataGatewayCommand.md) — builds and runs the commands
- [`TSqlCriteria`](./TSqlCriteria.md), [`IDataCriteria`](./IDataCriteria.md) — criteria
- [`TDbCommandBuilder`](../Common/TDbCommandBuilder.md) — the SQL builders behind the gateway
- [`TDbPropertiesTrait`](../TDbPropertiesTrait.md) — cached gateways via `getTableGateway()`
- [MANUAL_FOR_DATAGATEWAY](./MANUAL_FOR_DATAGATEWAY.md) — long-form guide
