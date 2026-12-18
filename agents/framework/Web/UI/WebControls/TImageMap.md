# Web/UI/WebControls/TImageMap

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TImageMap`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TImageMap.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TImageMap displays an image with clickable hotspot regions. Hotspots can navigate to URLs or trigger postbacks.

## Key Properties/Methods

- `HotSpots` - Collection of THotSpot objects
- `HotSpotMode` - Default behavior for hotspots; `NotSet` means `Navigate`. A hot spot's own non-`NotSet` mode wins
- `Target` - Default target window; applies to hot spots with an empty `Target`
- `onClick()` - Event raised when hotspot clicked
- `raisePostBackEvent()` - Handles postback from hotspots
- `addParsedObject()` - Adds hotspot objects from template

`getRenderHotSpot(THotSpot $hotspot)` (protected) clones the hot spot and applies the map's defaults to the clone, so the `HotSpots` collection keeps only the values that were set.

## See Also

- [TImage](./TImage.md)
- [THotSpot](./THotSpot.md)

## Change Log

- 4.3.3 — Rendering no longer writes the map's default `HotSpotMode` and `Target` into the hot spot objects; defaults apply to a per-render copy.
