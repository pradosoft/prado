# Data/SqlMap/Statements/TPreparedCommand

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TPreparedCommand`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TPreparedCommand.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TPreparedCommand`

Prepares a `TDbCommand` for a mapped statement: builds the SQL, applies limit/offset, and binds the parameter map values.

## Description

`TPreparedCommand` prepares SQL commands for execution. `create()` retrieves the prepared SQL from the statement's SQL text (including dynamic parameter replacement for [`TSimpleDynamicSql`](./TSimpleDynamicSql.md)), applies `LIMIT/OFFSET` paging through the connection's `TDbMetaData` command builder, and binds parameters via `applyParameterMap()`.

## Key Methods

```php
public function create(TSqlMapManager $manager, $connection, $statement, $parameterObject, $skip = null, $max = null)
protected function applyParameterMap($manager, $command, $prepared, $statement, $parameterObject)
```

### `create()`

When `$max` or `$skip` is given, the SQL is paged with `IDbCommandBuilder::applyLimitOffset()`. Throws `TDbException` (`dbmetadata_not_meta_data`) when the metadata's command builder does not implement `IDbCommandBuilder`.

### `applyParameterMap()`

Binds each parameter property value positionally (`bindValue($i + 1, ...)`):

- Empty `dbType` — the PDO type is derived from the value with `TDbCommandBuilder::getParamType()`.
- `dbType` beginning with `PDO::` — the constant is used directly (e.g. `PDO::PARAM_INT`).
- Otherwise the value is bound without an explicit type.

Driver-specific handling: a PHP `bool` is cast to `int` on the `firebird` driver (pdo_firebird binds a bool only to a `BOOLEAN` column; integer flag columns take `0`/`1`), and `PDO::PARAM_NULL` is replaced with `PDO::PARAM_STR` on the `ibm` driver (pdo_ibm rejects `PARAM_NULL`; a null string binds as SQL `NULL`).

## See Also

- [TPreparedStatement](./TPreparedStatement.md)
- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements

## Change Log
- 4.3.3 — An incompatible command builder throws `TDbException`; booleans are cast to integers on firebird and a null is bound as a string on ibm.
