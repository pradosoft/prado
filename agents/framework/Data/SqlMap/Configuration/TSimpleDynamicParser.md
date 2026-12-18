# Data/SqlMap/Configuration/TSimpleDynamicParser

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSimpleDynamicParser`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSimpleDynamicParser.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSimpleDynamicParser`

Handles `$propertyName$` direct string substitution in SQL.

## Description

`TSimpleDynamicParser` is a plain class (not a `TComponent`) that handles `$propertyName$` direct string substitution (not parameterized) in SQL. **Warning:** This is unsafe with user input as it doesn't use parameter binding.

## Methods

`parse($sqlText)` matches every `$name$` token (`PARAMETER_TOKEN_REGEXP`, `/\$([^\$]+)\$/`), replaces it with the placeholder `DYNAMIC_TOKEN` (`` `!` ``) and returns `['sql' => <rewritten SQL>, 'parameters' => <list of property names>]`. `TSqlMapXmlMappingConfiguration::prepareSql()` uses the result to build a `TSimpleDynamicSql`, which substitutes the values at execution time.

## Difference from Inline Parameters

| Syntax | Type | Safety |
|--------|------|--------|
| `#param#` | Parameterized | Safe |
| `$param$` | String substitution | Unsafe with user input |

## See Also

- [TSqlMapXmlMappingConfiguration](./TSqlMapXmlMappingConfiguration.md)

## Category

SqlMap Configuration
