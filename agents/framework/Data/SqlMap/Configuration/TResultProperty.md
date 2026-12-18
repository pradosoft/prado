# Data/SqlMap/Configuration/TResultProperty

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TResultProperty`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TResultProperty.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TResultProperty`

Maps a result set column to an object property.

## Description

`TResultProperty` defines how a single column in a result set is mapped to a property in the result object.

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `Property` | `string` | Name of the property in the result object |
| `Column` | `string` | Column name or index in the result set |
| `TypeHandler` | `string` | Optional type handler class name |
| `NullValue` | `mixed` | Value to use when column is NULL |
| `NumericNullValue` | `int` | Numeric value to treat as NULL |
| `Select` | `string` | Nested select statement ID for lazy loading |
| `ResultMap` | `string` | Nested result map for complex properties |
| `LazyLoad` | `bool` | Enable lazy loading |

## Key Methods

```php
public function getPropertyValue($registry, $row)
protected function getTypedValue($registry, $value)
protected function createTypeHandler($registry)
public function instanceOfListType($target)
public function instanceOfArrayType($target)
```

### `getPropertyValue($registry, $row)`

Reads the row value by column index first, then by column name, then falls back to a case-insensitive column-name match for drivers that fold column-name case (pdo_oci uppercases, pdo_pgsql lowercases unquoted names). When the value is `null` and `NullValue` is set, the `NullValue` is used instead.

## See Also

- [TResultMap](./TResultMap.md)

## Category

SqlMap Configuration

## Change Log
- 4.3.3 — `getPropertyValue()` matches the column name case-insensitively when no exact match exists.
