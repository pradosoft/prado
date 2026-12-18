# IO/Filter/TStreamFilter

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / [Filter](./INDEX.md) / **`TStreamFilter`**

## Class Info
**Location:** `framework/IO/Filter/TStreamFilter.php`
**Namespace:** `Prado\IO\Filter`
**Extends:** `\php_user_filter`
**Abstract:** yes
**Since:** 4.3.3

## Overview
The base of custom PHP stream filters. It runs the bucket loop, so a subclass implements only `convert()` and names itself by overriding `getFilterName()`. A subclass is registered once and attached to a stream with `append()`/`prepend()` or [`TStream::appendFilter()`](../TStream.md), which accepts the subclass class-string directly.

```php
class TRot13Filter extends TStreamFilter
{
    public static function getFilterName(): string { return 'prado.rot13'; }
    protected function convert(object $bucket, bool $closing): int
    {
        $bucket->data = str_rot13($bucket->data);
        return PSFS_PASS_ON;
    }
}
$stream->appendFilter(TRot13Filter::class);   // registers once, uses the class's name and mode
```

## Registration

| Method | Description |
|---|---|
| `static getFilterName(): string` | The name to register under; the base returns `''`. |
| `static getDefaultMode(): int` | `STREAM_FILTER_ALL` by default. |
| `static register(?string $name = null)` | `stream_filter_register()`; throws `TIOException` (`streamfilter_registration_failed` for an empty name, `streamfilter_already_registered` when the name is taken). Records the class for the name. |
| `static registerOnce(?string $name = null)` | Registers unless the name is already held by this class or a subclass; an empty name registers nothing. Throws `TIOException` `streamfilter_name_held` when another class, or a filter registered outside `register()`, holds the name. |
| `static getRegisteredClass(?string $name = null): ?string` | The class `register()` bound to the name, or null. PHP cannot report this itself. |
| `static isRegistered()` / `getRegisteredFilters()` | Whether a name is registered in the process (any class) / `stream_get_filters()`. |

A subclass overrides a filter by registering under its name first; a subclass that keeps its parent's name and is not meant to override it registers under its own name.

## Attaching

| Method | Description |
|---|---|
| `static attach($resource, string $name, int $mode, mixed $params = null, bool $prepend = false)` | Calls `stream_filter_append()`/`stream_filter_prepend()` with PHP's warnings suppressed, returning the filter resource or false. Rethrows an exception from the filter's `create()`; the filter is then not attached. A `zlib.*` or `bzip2.*` filter with parameters is first tried on a throwaway `php://memory` stream, and a refused parameter returns false with the target untouched (PHP would otherwise attach a default and write an end block on removal). |
| `static append($stream, ?string $name = null, ?int $mode = null, mixed $params = null)` / `prepend(...)` | For a [`TStream`](../TStream.md): `registerOnce()` then `TStream::appendFilter()`/`prependFilter()`, giving an owned, tracked [`TStreamFilterHandle`](./TStreamFilterHandle.md). For a raw resource: `attach()` and an owner-less handle. False when not attached. |
| `static remove($filter): bool` | By handle or raw resource; false when PHP keeps a filter whose final flush failed. |

## Implementing a Filter
- `convert(object $bucket, bool $closing): int` (abstract, protected): transform `$bucket->data` and return `PSFS_PASS_ON`, `PSFS_FEED_ME`, or `PSFS_ERR_FATAL`. `filter()` adds each bucket's length to `$consumed` and appends it to the output.
- `create(): bool` (protected): set up from `$this->params`; may throw to refuse its parameters, or return false to refuse without a reason. `onCreate()` converts the exception into the false PHP acts on and holds it for `attach()` to rethrow. A subclass that overrides `onCreate()` itself must not throw from it: PHP would leave the filter on the stream, never set up, with no handle to remove it.
- `onClose(): void`: cleanup hook.

## Change Log
- 4.3.3 — `create()` may throw to refuse; `attach()` rethrows and the filter is not attached (it stayed on the stream unset), and a refused `zlib.*`/`bzip2.*` parameter leaves the stream untouched (#1713, #1716, #1717).
- 4.3.3 — `registerOnce()` throws `streamfilter_name_held` when another class holds the name, and `getRegisteredClass()` names the holder (it returned silently, so the other class filtered the stream) (#1733, #1734).
