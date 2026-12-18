# Data/SqlMap/Configuration/TSqlMapXmlConfiguration

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapXmlConfiguration`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapXmlConfiguration.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapXmlConfiguration`

Parses the main SqlMap XML configuration file.

Inherits from [`TSqlMapXmlConfigBuilder`](./TSqlMapXmlConfigBuilder.md).

## Description

`TSqlMapXmlConfiguration` parses the top-level SqlMap XML configuration file (`sqlmap.xml`). It registers data sources, type handlers, and triggers loading of all `<sqlMap>` resource files.

## Key Methods

### `configure($filename)`

Configures the `TSqlMapManager` using the given XML configuration file: loads global `<property>` replacements, `<typeHandler>` entries, the `<connection>`, and all `<sqlMap>` resource files; then resolves nested result mappings, initializes discriminators, and attaches cache models.

### `attachCacheModels()`

Sets the cache model on each statement that declares a `cacheModel` property. An insert or update statement with a cache model also registers as a trigger statement, flushing that cache when it executes — the same as a `<flushOnExecute>` entry in the cache model.

### `replaceProperties($string)`

Replaces `${name}` placeholders with the corresponding global property value.

## See Also

- [TSqlMapXmlConfigBuilder](./TSqlMapXmlConfigBuilder.md)
- [TSqlMapXmlMappingConfiguration](./TSqlMapXmlMappingConfiguration.md)

## Category

SqlMap Configuration

## Change Log
- 4.3.3 — Insert and update statements with a cache model flush that cache when executed.
