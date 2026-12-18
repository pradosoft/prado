# Caching/TCacheDependency

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TCacheDependency`**

## Class Info
**Location:** `framework/Caching/TCacheDependency.php`
**Namespace:** `Prado\Caching`

## Overview
[TCacheDependency](./TCacheDependency.md) is the abstract base class for all cache dependency implementations. Extends [TComponent](../TComponent.md) and implements [ICacheDependency](./ICacheDependency.md).

## Base Class

```php
abstract class TCacheDependency extends \Prado\TComponent implements ICacheDependency {
}
```

The class has no members of its own. Subclasses implement `getHasChanged()` (the only method of [ICacheDependency](./ICacheDependency.md); no return type is declared). There is no `Enabled` property.

## Implementations

- [TFileCacheDependency](./TFileCacheDependency.md) - File modification time
- [TDirectoryCacheDependency](./TDirectoryCacheDependency.md) - Directory contents modification
- [TGlobalStateCacheDependency](./TGlobalStateCacheDependency.md) - Application global state
- [TApplicationStateCacheDependency](./TApplicationStateCacheDependency.md) - Application mode
- [TChainedCacheDependency](./TChainedCacheDependency.md) - Chains multiple dependencies

## See Also

- [TCache](./TCache.md) for full caching documentation