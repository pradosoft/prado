# Data/SqlMap/DataMapper/TSqlMapDuplicateException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapDuplicateException`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapDuplicateException.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapDuplicateException`

Duplicate statement or map ID during configuration.

## Description

`TSqlMapDuplicateException` is an empty subclass of `TSqlMapException`. `TSqlMapManager` throws it when a statement, result map or parameter map with an existing ID is added (`sqlmap_already_contains_statement`, `sqlmap_already_contains_result_map`, `sqlmap_already_contains_parameter_map`).

## See Also

- [TSqlMapException](./TSqlMapException.md)

## Category

SqlMap DataMapper
