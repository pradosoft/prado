# Data/SqlMap/Configuration/TSqlMapXmlConfigBuilder

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapXmlConfigBuilder`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapXmlConfigBuilder.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapXmlConfigBuilder`

Abstract base builder for parsing SqlMap XML configuration.

## Description

`TSqlMapXmlConfigBuilder` is the abstract base class (not a `TComponent`) of [`TSqlMapXmlConfiguration`](./TSqlMapXmlConfiguration.md) and [`TSqlMapXmlMappingConfiguration`](./TSqlMapXmlMappingConfiguration.md). It provides the shared XML helpers; all of them are `protected`. Errors are `TSqlMapConfigurationException`.

## Key Methods

### `createObjectFromNode($node)`

Creates a component from the node's `class` attribute with `Prado::createComponent()` and sets the other attributes as properties. A missing attribute raises `sqlmap_node_class_undef`.

### `setObjectPropFromNode($obj, $node, $except = [])`

Assigns each XML attribute (except those listed in `$except`) to the like-named property of `$obj`; an attribute that is not a settable property raises `sqlmap_invalid_property`.

### `getAbsoluteFilePath($basefile, $resource)`

Resolves `$resource` relative to the directory of `$basefile`, then as given; raises `sqlmap_unable_to_find_resource` when no file exists.

### `loadXmlDocument($filename, TSqlMapXmlConfiguration $config)`

Reads the file, expands `${name}` properties through `$config->replaceProperties()` and returns the `SimpleXMLElement`; raises `sqlmap_unable_to_find_config` when the file is missing.

### `getElementByIdValue($document, $tag, $value)`

Finds the first `<tag>` whose `id` attribute (`id`, `ID`, `Id` or `iD`) equals `$value`, or `null`.

### `getConfigFile()` (abstract)

Returns the path of the configuration file being processed; subclasses provide it for error messages.

## See Also

- [TSqlMapXmlConfiguration](./TSqlMapXmlConfiguration.md)
- [TSqlMapXmlMappingConfiguration](./TSqlMapXmlMappingConfiguration.md)

## Category

SqlMap Configuration
