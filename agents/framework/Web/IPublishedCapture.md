# Web/IPublishedCapture

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`IPublishedCapture`**

## Class Info
**Location:** `framework/Web/IPublishedCapture.php`
**Namespace:** `Prado\Web`
**Since:** 4.3.3

## Overview
IPublishedCapture is a lightweight contract for an [IPublishable](./IPublishable.md) that wants the published destination path and URL handed back after [TAssetManager::publishFilePath()](./TAssetManager.md) writes it. A virtual control (e.g. a TDot SVG) implements this to learn where it landed so it can render the published URL. Richer capturing publishers extend this interface to capture through the same primitive.

## Key Methods

- `setPublishedPath($path): void` — Captures the published destination path of the asset on publishing.
- `setPublishedUrl($path): void` — Captures the published URL of the asset on publishing.

## Implementation Notes

- [TAssetManager](./TAssetManager.md) calls both setters after it has written the asset and resolved the URL; for a single-file asset the URL carries the appended timestamp query when `AppendTimestamp` is enabled.
- Implement it alongside [IPublishable](./IPublishable.md); `publish()` alone does not receive the destination URL.

## See Also

- [IPublishable](./IPublishable.md)
- [TAssetManager](./TAssetManager.md)
