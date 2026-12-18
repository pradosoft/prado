# Caching/TGlobalStateCacheDependency

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TGlobalStateCacheDependency`**

## Class Info
**Location:** `framework/Caching/TGlobalStateCacheDependency.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCacheDependency`](./TCacheDependency.md)

## Overview
[TGlobalStateCacheDependency](./TGlobalStateCacheDependency.md) watches a PRADO global state value. The constructor takes the state name (`StateName` property); setting the name snapshots the current value from `Prado::getApplication()->getGlobalState()`. `getHasChanged()` is true when the current value is not strictly identical (`!==`) to that snapshot.

## Usage

```php
$dependency = new TGlobalStateCacheDependency('app_version');
$cache->set('key', $value, 0, $dependency);
```

## See Also

- [TCache](./TCache.md) for full caching documentation