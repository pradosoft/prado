# Data/SqlMap/Statements/TStaticSql

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TStaticSql`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TStaticSql.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TStaticSql`

Container for static SQL text.

## Description

`TStaticSql` (extends `TComponent`) holds the prepared form of a statement's SQL text. `buildPreparedStatement($statement, $sqlString)` builds a [`TPreparedStatement`](./TPreparedStatement.md) with [`TPreparedStatementFactory`](./TPreparedStatementFactory.md), and `getPreparedStatement($parameter = null)` returns it. [`TSimpleDynamicSql`](./TSimpleDynamicSql.md) extends it.

## See Also

- [TSimpleDynamicSql](./TSimpleDynamicSql.md)

## Category

SqlMap Statements
