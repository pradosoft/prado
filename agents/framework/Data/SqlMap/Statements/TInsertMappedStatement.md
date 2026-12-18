# Data/SqlMap/Statements/TInsertMappedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TInsertMappedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TInsertMappedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TInsertMappedStatement`

Insert statement executor.

Inherits from [`TMappedStatement`](./TMappedStatement.md).

## Description

`TInsertMappedStatement` handles `<insert>` statements. It inherits `executeInsert()` from `TMappedStatement` and overrides `executeUpdate()`, `executeQueryForMap()`, `executeQueryForList()` and `executeQueryForObject()` to throw `TSqlMapExecutionException` (`sqlmap_cannot_execute_update`, `sqlmap_cannot_execute_query_for_map`, `sqlmap_cannot_execute_query_for_list`, `sqlmap_cannot_execute_query_for_object`).

## See Also

- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements
