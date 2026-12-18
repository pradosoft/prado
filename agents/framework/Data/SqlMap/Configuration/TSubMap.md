# Data/SqlMap/Configuration/TSubMap

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSubMap`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSubMap.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSubMap`

A discriminator sub-map entry mapping a value to a result map.

## Description

`TSubMap` represents a single entry in a `TDiscriminator` mapping. It maps a column value to a result map ID. `TDiscriminator::initialize()` resolves `ResultMapping` to the `TResultMap` through the manager. Extends `Prado\TComponent`.

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `Value` | `string` | The discriminator column value |
| `ResultMapping` | `string` | The ID of the result map to use (the `resultMapping` attribute of `<subMap>`) |

## See Also

- [TDiscriminator](./TDiscriminator.md)

## Category

SqlMap Configuration
