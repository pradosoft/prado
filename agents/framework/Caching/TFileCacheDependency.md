# Caching/TFileCacheDependency

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TFileCacheDependency`**

## Class Info
**Location:** `framework/Caching/TFileCacheDependency.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCacheDependency`](./TCacheDependency.md)

## Overview
[TFileCacheDependency](./TFileCacheDependency.md) tracks a single file's modification time. The cache is invalidated when the file changes.

## Usage

```php
$dependency = new TFileCacheDependency('/path/to/config.xml');
$cache->set('key', $value, 0, $dependency);
```

## Properties

- `FileName` - Path to file to watch
- `Timestamp` - File modification time captured when `FileName` was set (read-only); `false` when the file was unreadable. `getHasChanged()` compares a fresh read with it.

`readFileTime($fileName)` (protected, @since 4.3.3) clears PHP's stat cache for the file before `filemtime()`, so a long-lived process sees a change made by another process; override it to supply a different clock.

## See Also

- [TCache](./TCache.md) for full caching documentation

## Change Log

- 4.3.3 — The stat cache is cleared before the modification time is read.
