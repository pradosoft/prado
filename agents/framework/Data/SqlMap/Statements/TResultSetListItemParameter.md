# Data/SqlMap/Statements/TResultSetListItemParameter

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TResultSetListItemParameter`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TResultSetListItemParameter.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TResultSetListItemParameter`

Result set list item parameter.

## Description

`TResultSetListItemParameter` (extends `TComponent`) is the argument passed to a row delegate in `TMappedStatement::runQueryForList()`. The constructor is `__construct($result, $parameter, &$list)`. Read-only properties: `Result` (the mapped result object of the row), `Parameter` (the statement's parameter object) and `List` (the result list, returned by reference so the delegate can add to it).

## Category

SqlMap Statements
