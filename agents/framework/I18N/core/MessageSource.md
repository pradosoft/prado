# I18N/core/MessageSource

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](INDEX.md) / **`MessageSource`**

**Location:** `framework/I18N/core/MessageSource.php`
**Namespace:** `Prado\I18N\core`

## Overview
Abstract base class for all message sources. Implements `IMessageSource` interface with caching and catalogue fallback support.

## Factory Method

```php
public static function &factory($type, $source = '.', $filename = '')  // returns by reference
```

| Type | Source Parameter |
|------|------------------|
| `'XLIFF'` | Directory containing `.xml`/`.xlf` files |
| `'PHP'` | Directory containing `.php` array files |
| `'gettext'` | Directory containing `.mo`/`.po` files |
| `'Database'` | Connection ID from application modules |

```php
$source = MessageSource::factory('XLIFF', '/path/to/messages/');
$source = MessageSource::factory('Database', 'db1');
```

An unknown `$type` throws `Exception` unless `$filename` names a custom `MessageSource_<type>` class file. The constructor is private; subclasses are created only through the factory.

## Catalogue Fallback

When loading `zh_CN`, the source tries:
1. `messages.zh_CN.xml`
2. `messages.zh.xml`
3. `messages.xml`

## Protected Methods (for Subclasses)

| Method | Description |
|--------|-------------|
| `&loadData($variant): array\|false` | Load messages from a resource (returned by reference; `false` or a non-array means the variant is skipped) |
| `getSource($variant): string` | Get resource identifier |
| `isValidSource($source): bool` | Validate resource exists |
| `getCatalogueList($catalogue): array` | Get variant list for fallback |
| `getLastModified($source): int` | Get resource mtime for cache |

## Loading, Culture, and Cache

`load($catalogue)` walks `getCatalogueList()`, skips variants whose `isValidSource()` is false, reads each from the cache (when set, keyed by `getLastModified()`) or from `loadData()`, and always returns `true`; `read()` returns `[variant => [source => target-or-[target, id, comments]]]`. `append($message)` records an untranslated message once for a later `save()`. A culture of `null` is treated as `''` when variants are computed.

```php
$source->setCache(new MessageCache('/tmp'));   // setCache(MessageCache); getCache(): ?MessageCache
```

## Change Log
- 4.3.3 — A source read without a culture or directory yields no variants instead of failing, and catalogue file names split at the trailing extension (`x.mod.mo`).
- 4.3.3 — `save()` of the PHP, XLIFF, and gettext sources clears the untranslated list; `update()` of the PHP and XLIFF sources returns `false` and leaves the file unchanged when no message matches.
- 4.3.3 — Message ids match exactly (string comparison), so numeric ids such as `"10"` and `"1e1"` stay distinct; gettext keeps numeric ids when merging.

## See Also

- [IMessageSource](./IMessageSource.md) - Interface definition
- [MessageSource_XLIFF](./MessageSource_XLIFF.md) - XLIFF implementation
- [MessageSource_PHP](./MessageSource_PHP.md) - PHP array implementation
- [MessageSource_gettext](./MessageSource_gettext.md) - GNU gettext implementation
- [MessageSource_Database](./MessageSource_Database.md) - Database implementation
