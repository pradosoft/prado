# Data/SqlMap/Statements/TSimpleDynamicSql

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TSimpleDynamicSql`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TSimpleDynamicSql.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TSimpleDynamicSql`

Dynamic SQL with simple property substitution.

## Description

`TSimpleDynamicSql` extends [`TStaticSql`](./TStaticSql.md) and handles dynamic SQL with `$property$` simple string substitution. The constructor takes the list of property names found by `TSimpleDynamicParser` (`__construct($mappings)`). `replaceDynamicParameter($sql, $parameter)` replaces each `` `!` `` token (`TSimpleDynamicParser::DYNAMIC_TOKEN`), in order, with `TPropertyAccess::get($parameter, $property)`; `TPreparedCommand::create()` calls it for every execution.

## Warning

`$property$` substitution is not safe with user input. Use `#property#` parameterized binding instead.

## See Also

- [TStaticSql](./TStaticSql.md)

## Category

SqlMap Statements
