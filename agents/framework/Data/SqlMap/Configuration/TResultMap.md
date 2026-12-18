# Data/SqlMap/Configuration/TResultMap

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TResultMap`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TResultMap.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TResultMap`

Defines how result set columns are mapped to object properties.

Inherits from `Prado\TComponent`.

## Description

`TResultMap` lets you control how data is extracted from query results and how columns are mapped to object properties. A ResultMap can describe column types, null value replacements, and complex property mappings including collections.

## Key Properties

### `ID`

A unique identifier for the resultMap.

### `Class`

The PHP class name or array instance to populate.

### `Columns` (read-only)

Returns the `TMap` of result columns ([`TResultProperty`](./TResultProperty.md)), keyed by each property's `Property` name.

### `Extends`

ID of another resultMap to extend (inherit properties from).

### `GroupBy`

Comma-separated list of properties for group-by optimization.

### `Discriminator`

The [`TDiscriminator`](./TDiscriminator.md) for polymorphic result mapping; the setter requires a `TDiscriminator`.

## Key Methods

### `addResultProperty($property)`

Adds a `TResultProperty` to `Columns`, keyed by its `Property` name.

### `createInstanceOfResult($registry)`

Creates a new instance of the result class, through the registered type handler's `createNewInstance()` when one exists for `Class`, otherwise through `$registry->createInstanceOf()`. A failure raises `TSqlMapException` (`sqlmap_unable_to_create_new_instance`).

### `resolveSubMap($registry, $row)`

Resolves the result map to use for a row: reads the discriminator column value, looks up the matching `TResultMap` with `TDiscriminator::getSubMap()` and resolves it recursively. Returns this map when there is no discriminator or no matching value.

## Example XML

```xml
<resultMap id="ProductResult" class="Product">
    <result property="id" column="product_id"/>
    <result property="name" column="product_name"/>
    <result property="category" column="category_id" 
            select="GetCategory" resultMap="CategoryResult"/>
</resultMap>
```

## See Also

- [TResultProperty](./TResultProperty.md)
- [TDiscriminator](./TDiscriminator.md)
- [TSubMap](./TSubMap.md)
- [TSqlMapStatement](./TSqlMapStatement.md)

## Category

SqlMap Configuration
