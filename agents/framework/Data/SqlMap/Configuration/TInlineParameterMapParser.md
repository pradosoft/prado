# Data/SqlMap/Configuration/TInlineParameterMapParser

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TInlineParameterMapParser`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TInlineParameterMapParser.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TInlineParameterMapParser`

Parses inline `#propertyName#` parameter syntax in SQL strings.

## Description

`TInlineParameterMapParser` parses inline `#propertyName#` parameter syntax in SQL strings. It is a plain class (not a `TComponent`); the `PARAMETER_TOKEN_REGEXP` constant (`/#([^#]+)#/`) matches each token.

### `parse($sqlText, $scope)`

Replaces every `#...#` token with `?` and returns `['sql' => <rewritten SQL>, 'parameters' => <list of TParameterProperty>]`. A token has the form `#property#` or `#property,attr=value,...#`: the first element sets `Property`, and each `name=value` pair calls the matching `TParameterProperty` setter (for example `type`, `typeHandler`, `dbType`, `nullValue`, `column`). An unknown attribute raises `TSqlMapUndefinedException` (`sqlmap_undefined_property_inline_map`); `$scope` is an array with the `file` and `node` keys used in that message. Each attribute is split at its first `=`, so a value keeps any later `=` (`nullValue=a=b` gives `a=b`); an attribute without `=` throws [`TSqlMapConfigurationException`](../DataMapper/TSqlMapConfigurationException.md) (`sqlmap_inline_property_value_required`).

The result is consumed by `TSqlMapXmlMappingConfiguration`, which builds an inline [`TParameterMap`](./TParameterMap.md) from the returned parameters.

## See Also

- [TSqlMapXmlMappingConfiguration](./TSqlMapXmlMappingConfiguration.md)
- [TParameterMap](./TParameterMap.md)

## Category

SqlMap Configuration

## Change Log

- 4.3.3 — An attribute without `=` throws `sqlmap_inline_property_value_required`, and an `=` inside a value is kept; a missing value raised a warning and `nullValue=a=b` became `a`.
