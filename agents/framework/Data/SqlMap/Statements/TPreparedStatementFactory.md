# Data/SqlMap/Statements/TPreparedStatementFactory

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TPreparedStatementFactory`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TPreparedStatementFactory.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TPreparedStatementFactory`

Factory for creating prepared statements.

## Description

`TPreparedStatementFactory` is a plain class. Its constructor takes the [`TSqlMapStatement`](../Configuration/TSqlMapStatement.md) and the SQL string (`__construct($statement, $sqlString)`); `prepare()` returns a `TPreparedStatement` holding that SQL and, when the statement has a parameter map, the property names of the map in order. `TStaticSql::buildPreparedStatement()` uses it.

## See Also

- [TPreparedStatement](./TPreparedStatement.md)

## Category

SqlMap Statements
