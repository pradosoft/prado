# Data/SqlMap/Configuration/TDiscriminator

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TDiscriminator`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TDiscriminator.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TDiscriminator`

Supports polymorphic result mapping based on column values.

## Description

`TDiscriminator` maps a column value to a sub-result-map for polymorphic result mapping (similar to Hibernate's discriminators).

Extends `Prado\TComponent`.

## Key Properties

| Property | Description |
|---|---|
| `Column` | Name of the discriminator column |
| `ColumnIndex` | Integer index of the discriminator column |
| `Type` | Type of the column value |
| `TypeHandler` | Type handler class for the column value |
| `NullValue` | Value to treat as NULL |
| `Mapping` (read-only) | The [`TResultProperty`](./TResultProperty.md) built by `initMapping()` |

## Key Methods

### `addSubMap($subMap)`

Registers a [`TSubMap`](./TSubMap.md) (the `<subMap>` element).

### `initMapping($resultMap)`

Creates the `Mapping` `TResultProperty` for the owning result map, copying `Column`, `ColumnIndex`, `Type`, `TypeHandler` and `NullValue`.

### `initialize($manager)`

Resolves each registered `TSubMap` to the `TResultMap` named by its `ResultMapping`, keyed by the sub map's `Value`. Called after the result maps have been loaded.

### `getSubMap($value)`

Returns the [`TResultMap`](./TResultMap.md) for a discriminator value, or `null` when no sub map matches. (It returns the resolved result map, not the `TSubMap`.)

## See Also

- [TResultMap](./TResultMap.md)
- [TSubMap](./TSubMap.md)

## Category

SqlMap Configuration
