# Data/SqlMap/Statements/TPreparedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TPreparedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TPreparedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TPreparedStatement`

Prepared statement wrapper.

## Description

`TPreparedStatement` (extends `TComponent`) holds the SQL text with `?` placeholders and the parameter names produced when a mapped statement is configured. `TStaticSql::getPreparedStatement()` returns it and `TPreparedCommand::create()` reads it.

| Property | Description |
|---|---|
| `PreparedSql` | SQL text; default `''` |
| `ParameterNames` | `TList` of property names in placeholder order; `getParameterNames($needed = true)` creates the list on demand and returns `null` when `$needed` is `false` and none exists |
| `ParameterValues` | `TMap` of parameter values, created on demand like `ParameterNames` |

`__sleep()` leaves out empty `ParameterNames` and `ParameterValues` when the statement is serialized (for example into the SqlMap cache).

## See Also

- [TPreparedCommand](./TPreparedCommand.md)

## Category

SqlMap Statements
