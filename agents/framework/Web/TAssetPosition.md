# Web/TAssetPosition

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TAssetPosition`**

## Class Info
**Location:** `framework/Web/TAssetPosition.php`
**Namespace:** `Prado\Web`
**Extends:** `TEnumerable`
**Since:** 4.4.0

## Overview
TAssetPosition is where the scripts of a [TAssetBundle](TAssetBundle.md) render.

| Value | Scripts render |
|---|---|
| `Head` | in the `<head>` of the page, by `THead` |
| `Form` | in the form, before the first control that needs them. Default |

## Gotchas

- Head scripts run before form scripts. The scripts of a bundle that a `Head` bundle requires render in the head too, and are not rendered again in the form.
- A `Head` bundle is registered before the head renders. One registered after the head scripts rendered, or while the form renders, registers its scripts in the form.
- Stylesheets always render in the head.

## See Also

- [TAssetBundle](TAssetBundle.md), [TClientScriptManager](UI/TClientScriptManager.md)
