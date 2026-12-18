# Caching/TApplicationStateCacheDependency

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TApplicationStateCacheDependency`**

## Class Info
**Location:** `framework/Caching/TApplicationStateCacheDependency.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCacheDependency`](./TCacheDependency.md)

## Overview
[TApplicationStateCacheDependency](./TApplicationStateCacheDependency.md) `getHasChanged()` returns true when the application mode (`Prado::getApplication()->getMode()`) is not `TApplicationMode::Performance`, so cached data is never reused in the `Off`, `Debug`, or `Normal` modes. See [TApplicationMode](../TApplicationMode.md).

## Usage

```php
$dependency = new TApplicationStateCacheDependency();
$cache->set('key', $value, 0, $dependency);
```

## See Also

- [TCache](./TCache.md) for full caching documentation