# Data/SqlMap/Statements/TSelectMappedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TSelectMappedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TSelectMappedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TSelectMappedStatement`

Select statement executor.

Inherits from [`TMappedStatement`](./TMappedStatement.md).

## Description

`TSelectMappedStatement` handles `<select>` statements. It overrides `executeInsert()` and `executeUpdate()` to throw `TSqlMapExecutionException` (`sqlmap_cannot_execute_insert`, `sqlmap_cannot_execute_update`). Note that `TSqlMapXmlMappingConfiguration` currently creates plain `TMappedStatement` objects for `<select>` and `<statement>` elements, so this class is not used by the XML loader.

## See Also

- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements
