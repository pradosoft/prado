# IO/Filter/INDEX.md

### Directories
[framework](../../INDEX.md) / [IO](../INDEX.md) / **`Filter`**

## Purpose

PHP stream filters for [`TStream`](../TStream.md) (`Prado\IO\Filter`). **Since 4.3.3.**

## Classes

- **[`TStreamFilter`](TStreamFilter.md)** — Abstract `php_user_filter` base: runs the bucket loop so a subclass implements only `convert()` and names itself with `getFilterName()`. `register()`/`registerOnce()` register it (`streamfilter_already_registered`, `streamfilter_name_held`, `streamfilter_registration_failed`); `append()`/`prepend()` or `TStream::appendFilter()` attach it. `create()` may throw to refuse its parameters.
- **[`TStreamFilterHandle`](TStreamFilterHandle.md)** — Wraps the resource `stream_filter_append()`/`stream_filter_prepend()` return; `remove()` detaches the filter, and untracks it on the owning `TStream` when it has one. `getResource()` exposes the raw handle.
