# Data/SqlMap/Configuration/TSqlMapCacheModel

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Configuration](./INDEX.md) / **`TSqlMapCacheModel`**

## Class Info
**Location:** `framework/Data/SqlMap/Configuration/TSqlMapCacheModel.php`
**Namespace:** `Prado\Data\SqlMap\Configuration`

## Overview
`Prado\Data\SqlMap\Configuration\TSqlMapCacheModel`

Cache configuration for statements.

## Description

`TSqlMapCacheModel` configures caching for statements. Cache models can use different eviction strategies.

## Cache Types

| Type | Description |
|------|-------------|
| `Basic` | Prado application cache (`TSqlMapApplicationCache`) |
| `LRU` | Least Recently Used eviction (`TSqlMapLruCache`) |
| `FIFO` | First In First Out eviction (`TSqlMapFifoCache`) |

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `ID` | `string` | Unique cache identifier |
| `Implementation` | `string` | Cache type: `Basic`, `LRU`, or `FIFO` |
| `FlushInterval` | `int` | Seconds before the cached value expires (0 = never) |

Default `Implementation` is `Basic`. An implementation name that was added with `TSqlMapCacheModel::registerCacheType()` is accepted as well; other values must be a `TSqlMapCacheTypes` constant, otherwise `TPropertyValue::ensureEnum()` throws.

## Key Methods

```php
public static function registerCacheType($type, $className)
public function initialize($cache = null)
public function getImplementationClass()
public function registerTriggerStatement($mappedStatement)
public function flush()
public function get($key)
public function set($key, $value)
public function getHitRatio()
```

- `registerCacheType($type, $className)` — static; maps a custom implementation name to a cache class that `initialize()` instantiates with the cache model as its argument.
- `initialize($cache = null)` — uses `$cache` when given, otherwise creates `getImplementationClass()` with `Prado::createComponent()`.
- `registerTriggerStatement()` — attaches the mapped statement's `OnExecuteQuery` event to `flush()`, so executing the statement clears this cache.
- `get()`/`set()` — accept a `TSqlMapCacheKey` or its hash; `set()` stores nothing for a `null` value.
- `getHitRatio()` — cache hits over requests since instantiation.

## See Also

- [TSqlMapCacheTypes](./TSqlMapCacheTypes.md)
- [TSqlMapCacheKey](./TSqlMapCacheKey.md)

## Category

SqlMap Configuration

## Change Log
- 4.3.3 — Insert and update statements with a cache model register as flush triggers (`TSqlMapXmlConfiguration::attachCacheModels()`).
