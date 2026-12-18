# Util/Behaviors/TPageGlobalizationCharsetBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TPageGlobalizationCharsetBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TPageGlobalizationCharsetBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TPageGlobalizationCharsetBehavior` extends [TBehavior](../TBehavior.md) (`@since 4.2.0`). It attaches to pages and adds a charset `TMetaTag` to the page head from `getGlobalization()->getCharset()`. If there is no globalization configured, 'utf-8' is used. Nothing is added when the behavior is disabled or the page has no head.

## Key Properties/Methods

- `events()` - Returns `['OnInitComplete' => 'addCharsetMeta']`
- `addCharsetMeta($page, $param)` - Adds charset meta tag to page head
- `getCheckMetaCharset()` / `setCheckMetaCharset($value)` - Boolean, default `false`. When true, skips adding the tag if a meta tag that only has a charset already exists

## See Also

- [TPageNoCacheBehavior](./TPageNoCacheBehavior.md)
- [TGlobalization](../../I18N/TGlobalization.md)
