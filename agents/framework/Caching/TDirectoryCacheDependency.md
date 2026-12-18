# Caching/TDirectoryCacheDependency

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TDirectoryCacheDependency`**

## Class Info
**Location:** `framework/Caching/TDirectoryCacheDependency.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCacheDependency`](./TCacheDependency.md)

## Overview
[TDirectoryCacheDependency](./TDirectoryCacheDependency.md) tracks the modification time of all files within a directory. The cache is invalidated when any file changes.

## Usage

```php
$dependency = new TDirectoryCacheDependency('/path/to/templates');

// Track only top-level files (no recursion)
$dependency->setRecursiveCheck(true);
$dependency->setRecursiveLevel(0);

$cache->set('key', $value, 0, $dependency);
```

## Properties

- `Directory` - Path to directory to watch (resolved with `realpath()`; throws `TInvalidDataValueException` `directorycachedependency_directory_invalid` when it is not a directory); the constructor takes it
- `RecursiveCheck` - Whether to check subdirectories (default: true)
- `RecursiveLevel` - Depth limit (-1 = unlimited, 0 = top-level only)

## Change Detection

`getHasChanged()` clears PHP's stat cache for the directory and every path it scans, so a long-lived process sees changes made by another process. It returns `true` when the directory has been removed. `generateTimestamps()` throws `TIOException` (`directorycachedependency_directory_invalid`) for a directory it cannot open, without a PHP warning (@since 4.3.3).

## Extension Points

Override `validateFile($fileName)` or `validateDirectory($directory)` to selectively include/exclude files.

## See Also

- [TCache](./TCache.md) for full caching documentation

## Change Log

- 4.3.3 — A removed directory reports as changed, and an unopenable directory throws `TIOException` instead of raising a PHP warning.
- 4.3.3 — The stat cache is cleared before timestamps are read, so a long-lived process sees another process's change.
