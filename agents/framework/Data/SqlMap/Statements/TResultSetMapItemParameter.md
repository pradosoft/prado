# Data/SqlMap/Statements/TResultSetMapItemParameter

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TResultSetMapItemParameter`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TResultSetMapItemParameter.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TResultSetMapItemParameter`

Result set map item parameter.

## Description

`TResultSetMapItemParameter` (extends `TComponent`) is the argument passed to a row delegate in `TMappedStatement::runQueryForMap()`. The constructor is `__construct($key, $value, $parameter, &$map)`. Read-only properties: `Key`, `Value` (the row's key and value), `Parameter` (the statement's parameter object) and `Map` (the result map, returned by reference so the delegate can add to it).

## Category

SqlMap Statements
