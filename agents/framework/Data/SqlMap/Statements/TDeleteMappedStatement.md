# Data/SqlMap/Statements/TDeleteMappedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TDeleteMappedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TDeleteMappedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TDeleteMappedStatement`

Delete statement executor.

Inherits from [`TUpdateMappedStatement`](./TUpdateMappedStatement.md) (and through it [`TMappedStatement`](./TMappedStatement.md)).

## Description

`TDeleteMappedStatement` handles `<delete>` statements. It is an empty subclass of `TUpdateMappedStatement`, so it runs `executeUpdate()` and throws `TSqlMapExecutionException` for insert and query calls.

## See Also

- [TUpdateMappedStatement](./TUpdateMappedStatement.md)
- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements
