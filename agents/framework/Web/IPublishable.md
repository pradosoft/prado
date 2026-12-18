# Web/IPublishable

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`IPublishable`**

## Class Info
**Location:** `framework/Web/IPublishable.php`
**Namespace:** `Prado\Web`
**Since:** 4.3.3

## Overview
IPublishable is a lightweight contract for things that publish to the asset directory by generating their own content under a translated file name, rather than being copied from a source file on disk. A control can be its own virtual file — generated on the fly, with a unique, content-derived name (e.g. an SVG produced by a TDot control) — without being copied from a source file on disk. Richer publishers extend this interface to ride on the same publishing primitive.

## Key Methods

- `getAssetFilePath()` — The virtual file path that determines where the content publishes: its directory keys the published hash directory and its basename is the published file name. A trailing slash ("/") designates a directory. Returns `null|false|string`; `null` cancels publishing, `false` or an empty string is invalid.
- `getAssetModificationDate()` — The modification/version time used to decide whether a republish is needed. Distinct content should yield a distinct file name (so this can simply return 0). Returns `false|int`.
- `publish(string $dst): ?bool` — Generates and writes the content to the destination. Returns whether the content was published; `null` when published without post-processing being raised.

## Implementation Notes

- Pass an `IPublishable` directly to [TAssetManager::publish()](./TAssetManager.md) / `publishFilePath()`; the manager dispatches to its virtual-asset route.
- The virtual path's directory keys the hashed published directory and its basename is the published file name; a trailing separator designates a directory.
- An `IPublishedCapture` asset additionally receives its published path and URL after writing — see [IPublishedCapture](./IPublishedCapture.md).

## See Also

- [IPublishedCapture](./IPublishedCapture.md)
- [TAssetManager](./TAssetManager.md)
