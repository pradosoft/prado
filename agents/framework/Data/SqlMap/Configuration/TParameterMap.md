# Data/SqlMap/Configuration/TParameterMap

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TParameterMap`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TParameterMap.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TParameterMap`

Defines how object properties are mapped to SQL statement parameters.

Inherits from `Prado\TComponent`.

## Description

`TParameterMap` holds one or more parameter elements that map object properties to placeholders in a SQL statement. It defines an ordered list of values that match up with the placeholders of a parameterized query statement.

## Key Properties

### `ID`

A unique identifier for the parameterMap.

### `Properties` (read-only)

Returns a `TList` of [`TParameterProperty`](./TParameterProperty.md) objects, in placeholder order.

### `Extends`

ID of another parameterMap to extend (the `extends` attribute). `TSqlMapXmlMappingConfiguration` copies the super map's properties to the front of this map.

## Key Methods

### `addProperty(TParameterProperty $property)`

Appends a property to the list and registers it by its `Property` name.

### `insertProperty($index, TParameterProperty $property)`

Inserts a property at a specific list index (also registered by name).

### `getProperty($index)`

Gets a property by name (string) or list position (int). Any other type raises `TSqlMapException` (`sqlmap_index_must_be_string_or_int`).

### `getPropertyNames()`

Returns the registered property names (the keys of the internal `TMap`).

### `getPropertyValue($registry, $property, $parameterValue)`

`$property` is a `TParameterProperty`. Reads the property value from `$parameterValue` with `TPropertyAccess::get()` (an inaccessible property raises `TSqlMapException`, `sqlmap_unable_to_get_property_for_parameter`), then applies the type handler's `getParameter()`, converts a value identical to `NullValue` to `null`, and finally converts to `Type` through `$registry->convertToType()`.

## Example XML

```xml
<parameterMap id="ProductParam">
    <parameter property="name" column="product_name"/>
    <parameter property="price" column="product_price"/>
</parameterMap>

<insert id="InsertProduct" parameterMap="ProductParam">
    INSERT INTO products (product_name, product_price) VALUES (?, ?)
</insert>
```

## See Also

- [TParameterProperty](./TParameterProperty.md)
- [TSqlMapStatement](./TSqlMapStatement.md)

## Category

SqlMap Configuration
