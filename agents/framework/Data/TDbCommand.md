# Data/TDbCommand

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbCommand`**

## Class Info
**Location:** `framework/Data/TDbCommand.php`
**Namespace:** `Prado\Data`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** [`IDbCommand`](./IDbCommand.md) (which extends [`IDataCommand`](./IDataCommand.md))

## Overview
`TDbCommand` represents one SQL statement to run against a [`TDbConnection`](./TDbConnection.md). It is created by `TDbConnection::createCommand($sql)`, which instantiates the class named by `TDbDriverCapabilities::getCommandClass($driver)`: `TDbCommand` for every driver except Oracle, which uses `TOracleDbCommand` (a workaround for the PHP 8.2 pdo_oci prepared-statement crash that substitutes quoted values at execution time). Constructing it directly needs a `TDbConnection`, not just an `IDataConnection`.

The statement is compiled lazily: `bindValue()`/`bindParameter()` call `prepare()` automatically, while `execute()`/`query()`/`queryRow()`/`queryScalar()` on an unprepared command run the text directly through the PDO (`exec()` / `query()`). Calling `prepare()` explicitly pays off when one statement runs many times.

## Properties

| Property | Description |
|----------|-------------|
| `Text` | The SQL. `setText()` calls `cancel()`, discarding any prepared statement. |
| `Connection` | The owning `TDbConnection` (protected setter; @since 4.3.3). |
| `PdoStatement` | The `PDOStatement`, or `null` until prepared (protected setter; @since 4.3.3). |
| `DebugStatementText` | The prepared statement's `queryString`, else `Text`; used in error messages. |

## Methods

```php
$cmd = $conn->createCommand('SELECT * FROM users WHERE id = :id');
$cmd->bindValue(':id', 42, PDO::PARAM_INT);   // by value; $dataType null = PDO default (string)
$cmd->bindParameter(':id', $var, PDO::PARAM_INT, $length); // by reference, read at execution; $length for OUTPUT params

$reader = $cmd->query();          // TDbDataReader
$row    = $cmd->queryRow();       // first row; $fetchAssociative = false gives a numeric array; false if none
$value  = $cmd->queryScalar();    // first column of first row; false if none; a stream resource is read to a string
$col    = $cmd->queryColumn();    // first column of every row (array)
$rows   = $cmd->queryAll();       // query()->readAll(); @since 4.3.3
$n      = $cmd->execute();        // non-query; rows affected
```

- `prepare()` / `cancel()` come from [`IDbCommand`](./IDbCommand.md); `cancel()` only drops the statement.
- `getColumnTypeFromValue($value)` (@since 4.3.3) maps a PHP value to `PDO::PARAM_BOOL|INT|STR|NULL`, or `null` for other types. It also returns `null` for drivers where `TDbDriverCapabilities::requiresUntypedParameters()` is true (pdo_ibm): callers must then **omit** the type argument rather than pass `null`, which PHP coerces to `PARAM_NULL`. Supersedes the deprecated static `TDbCommandBuilder::getPdoType()`.
- `query()` returns a [`TDbDataReader`](./TDbDataReader.md) over the same statement; `queryRow()`, `queryScalar()`, and `queryAll()` close the cursor / consume it.
- Failures: `dbcommand_prepare_failed`, `dbcommand_execute_failed`, `dbcommand_query_failed` (all `TDbException`; the message includes the statement text).
- Serialization (@since 4.3.3): the prepared `PDOStatement` is excluded and re-prepared on demand.

## Usage

```php
$connection = new TDbConnection($dsn, $user, $pass);
$connection->Active = true;

$command = $connection->createCommand('SELECT * FROM users WHERE id = :id');
$command->bindValue(':id', $userId);
$user = $command->queryRow();
```

## See Also

- [IDataCommand](./IDataCommand.md) / [IDbCommand](./IDbCommand.md) - Interfaces this class implements
- [TDbConnection](./TDbConnection.md) - Database connection and command factory
- [TDbDataReader](./TDbDataReader.md) - Result set iterator
- [TDbDriverCapabilities](./TDbDriverCapabilities.md) - `getCommandClass()` and `requiresUntypedParameters()`
