# Data/SqlMap/Configuration/TSqlMapSelect

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapSelect`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapSelect.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapSelect`

Select statement configuration.

Inherits from [`TSqlMapStatement`](./TSqlMapStatement.md).

## Description

`TSqlMapSelect` corresponds to the `<select>` element. It extends the base statement with a `Generate` property that is only stored.

## Key Properties

### `Generate`

The `generate` attribute value (default `null`). It is a plain getter/setter pair: the framework does not read it when it builds or runs statements.

## See Also

- [TSqlMapStatement](./TSqlMapStatement.md)
- [TSqlMapGateway](../TSqlMapGateway.md)

## Category

SqlMap Configuration
