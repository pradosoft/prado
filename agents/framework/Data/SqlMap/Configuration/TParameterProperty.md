# Data/SqlMap/Configuration/TParameterProperty

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TParameterProperty`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TParameterProperty.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TParameterProperty`

Maps an object property to a SQL parameter.

## Description

`TParameterProperty` defines how a property in a PHP object is mapped to a parameter in a SQL statement.

## Key Properties

All properties default to `null`; each has a getter and a setter.

| Property | Type | Description |
|----------|------|-------------|
| `Property` | `string` | Name of the property (or array key) read from the parameter object |
| `Column` | `string` | Column name |
| `Type` | `string` | Type used to convert the value through `TSqlMapTypeHandlerRegistry::convertToType()` |
| `DbType` | `string` | Database type of the parameter |
| `TypeHandler` | `string` | Optional type handler class name |
| `NullValue` | `mixed` | Value that is sent as NULL (compared with `===`) |

`__sleep()` omits properties that are `null` to keep serialized (cached) mappings small.

## See Also

- [TParameterMap](./TParameterMap.md)

## Category

SqlMap Configuration
