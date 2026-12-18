# Data/SqlMap/DataMapper/TSqlMapExecutionException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapExecutionException`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapExecutionException.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapExecutionException`

Runtime SQL execution errors.

## Description

`TSqlMapExecutionException` is an empty subclass of `TSqlMapException`, thrown at run time when a mapped statement cannot perform the requested operation (the `sqlmap_cannot_execute_*` codes of the select, insert and update mapped statements), when executing a statement fails, or when a lazy-load list is invalid (`sqlmap_invalid_lazyload_list`).

## See Also

- [TSqlMapException](./TSqlMapException.md)

## Category

SqlMap DataMapper
