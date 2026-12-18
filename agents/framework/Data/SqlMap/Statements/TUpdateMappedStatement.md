# Data/SqlMap/Statements/TUpdateMappedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TUpdateMappedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TUpdateMappedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TUpdateMappedStatement`

Update statement executor.

Inherits from [`TMappedStatement`](./TMappedStatement.md).

## Description

`TUpdateMappedStatement` handles `<update>` statements. It inherits `executeUpdate()` from `TMappedStatement` and overrides `executeInsert()`, `executeQueryForMap()`, `executeQueryForList()` and `executeQueryForObject()` to throw `TSqlMapExecutionException` (`sqlmap_cannot_execute_insert`, `sqlmap_cannot_execute_query_for_map`, `sqlmap_cannot_execute_query_for_list`, `sqlmap_cannot_execute_query_for_object`). [`TDeleteMappedStatement`](./TDeleteMappedStatement.md) extends it.

## See Also

- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements
