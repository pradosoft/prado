# Data/SqlMap/DataMapper/TInvalidPropertyException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TInvalidPropertyException`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TInvalidPropertyException.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TInvalidPropertyException`

Exception thrown when property access fails.

## Description

`TInvalidPropertyException` is an empty subclass of [`TSqlMapException`](./TSqlMapException.md) that `TPropertyAccess` throws when it cannot read or write a property path (`sqlmap_invalid_property`) or when the target of a nested path is not an object (`sqlmap_invalid_property_type`). `TParameterMap` converts the exception into a `TSqlMapException` (`sqlmap_unable_to_get_property_for_parameter`).

## See Also

- [TPropertyAccess](./TPropertyAccess.md)

## Category

SqlMap DataMapper
