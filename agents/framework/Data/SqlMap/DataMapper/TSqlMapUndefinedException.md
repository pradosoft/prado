# Data/SqlMap/DataMapper/TSqlMapUndefinedException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapUndefinedException`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapUndefinedException.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapUndefinedException`

Reference to unknown statement or map.

## Description

`TSqlMapUndefinedException` is an empty subclass of `TSqlMapException`. `TSqlMapManager` throws it when a statement, result map or parameter map ID is unknown (`sqlmap_contains_no_statement`, `sqlmap_contains_no_result_map`, `sqlmap_contains_no_parameter_map`), and `TInlineParameterMapParser` throws it for an unknown inline attribute (`sqlmap_undefined_property_inline_map`).

## See Also

- [TSqlMapException](./TSqlMapException.md)

## Category

SqlMap DataMapper
