# Util/Behaviors/TPageNoCacheBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TPageNoCacheBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TPageNoCacheBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TPageNoCacheBehavior` extends [TBehavior](../TBehavior.md) (`@since 4.2.0`). It attaches to pages and adds no-cache meta tags to the page head: `Expires` (`Fri, Jan 01 1900 00:00:00 GMT`), `Pragma` (`no-cache`) and `Cache-Control` (`no-cache`). Nothing is added when the behavior is disabled or the page has no head.

## Key Properties/Methods

- `events()` - Returns `['OnInitComplete' => 'addNoCacheMeta']`
- `addNoCacheMeta($page, $param)` - Adds no-cache meta tags (Expires, Pragma, Cache-Control)
- `getCheckMetaNoCache()` / `setCheckMetaNoCache($value)` - Boolean, default `false` (for performance). When true, each of the three tags is skipped if a meta tag with that `HttpEquiv` (case-insensitive) already exists

## See Also

- [TPageGlobalizationCharsetBehavior](./TPageGlobalizationCharsetBehavior.md)
