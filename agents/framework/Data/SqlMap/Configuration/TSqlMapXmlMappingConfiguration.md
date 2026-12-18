# Data/SqlMap/Configuration/TSqlMapXmlMappingConfiguration

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapXmlMappingConfiguration`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapXmlMappingConfiguration.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapXmlMappingConfiguration`

Parses individual SQL mapping XML files.

Inherits from [`TSqlMapXmlConfigBuilder`](./TSqlMapXmlConfigBuilder.md).

## Description

`TSqlMapXmlMappingConfiguration` parses individual SQL mapping XML files for a [`TSqlMapXmlConfiguration`](./TSqlMapXmlConfiguration.md) and registers the results with its `TSqlMapManager`. The constructor takes the parent `TSqlMapXmlConfiguration`.

## Key Methods

### `configure($filename)`

The only public method. It loads the file (expanding `${name}` properties), adds a `TFileCacheDependency` for the file to the manager's cache dependencies, and then processes, in this order, every `<resultMap>`, `<parameterMap>`, `<statement>`, `<select>`, `<insert>`, `<update>`, `<delete>`, `<procedure>` and `<cacheModel>` element (found with `//tag` XPath), and finally registers the cache flush triggers.

The `protected` loaders build these objects and register them with the manager:

| Element | Result |
|---|---|
| `<resultMap>` | [`TResultMap`](./TResultMap.md) with [`TResultProperty`](./TResultProperty.md) children, an optional [`TDiscriminator`](./TDiscriminator.md) and its [`TSubMap`](./TSubMap.md)s; `extends` merges the parent map's `Columns`. A `<subMap>` without `<discriminator>` raises `sqlmap_undefined_discriminator`. |
| `<parameterMap>` | [`TParameterMap`](./TParameterMap.md) with [`TParameterProperty`](./TParameterProperty.md) children; `extends` copies the parent map's properties to the front. |
| `<statement>` | [`TSqlMapStatement`](./TSqlMapStatement.md) in a `TMappedStatement` |
| `<select>` | [`TSqlMapSelect`](./TSqlMapSelect.md) in a `TMappedStatement`, wrapped in a `TCachingStatement` when `cacheModel` is set |
| `<insert>` | [`TSqlMapInsert`](./TSqlMapInsert.md) in a `TInsertMappedStatement`; a nested `<selectKey>` becomes a [`TSqlMapSelectKey`](./TSqlMapSelectKey.md) statement with the ID `<insertId>.SelectKey` |
| `<update>`, `<delete>` | [`TSqlMapUpdate`](./TSqlMapUpdate.md) / [`TSqlMapDelete`](./TSqlMapDelete.md) in a `TUpdateMappedStatement` / `TDeleteMappedStatement` |
| `<procedure>` | Not implemented; the loader is an empty stub |
| `<cacheModel>` | [`TSqlMapCacheModel`](./TSqlMapCacheModel.md); `<property name= value=>` children set properties on the cache implementation, `<flushInterval seconds/minutes/hours/days/duration>` sets `FlushInterval`, and `<flushOnExecute statement=>` registers the named statements as flush triggers |

A statement with `extends` has the text of the element it extends (looked up by `id` among all elements) prepended to its own text; a missing parent raises `sqlmap_unable_to_find_parent_sql`.

## Inline Parameter Syntax

| Syntax | Description |
|--------|-------------|
| `#propertyName#` | Parameterized binding (safe); parsed by [`TInlineParameterMapParser`](./TInlineParameterMapParser.md) into an inline parameter map with the ID `<statementId>-InLineParameterMap` (only when the statement has no `parameterMap`) |
| `$propertyName$` | String substitution (unsafe, avoid user input); parsed by [`TSimpleDynamicParser`](./TSimpleDynamicParser.md) into a `TSimpleDynamicSql`. Statements without it use a `TStaticSql` |
| `##` and `$$` | Escape a literal `#` or `$` in the SQL text |

The class constants `SIMPLE_MARK` (`$`), `INLINE_SYMBOL` (`#`), `ESCAPED_SIMPLE_MARK_REGEXP`, `ESCAPED_INLINE_SYMBOL_REGEXP`, `SIMPLE_PLACEHOLDER` and `INLINE_PLACEHOLDER` implement the escaping.

## See Also

- [TSqlMapXmlConfigBuilder](./TSqlMapXmlConfigBuilder.md)
- [TSqlMapXmlConfiguration](./TSqlMapXmlConfiguration.md)

## Category

SqlMap Configuration
