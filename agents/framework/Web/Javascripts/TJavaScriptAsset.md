# Web/Javascripts/TJavaScriptAsset

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Javascripts](./INDEX.md) / **`TJavaScriptAsset`**

## Class Info
**Location:** `framework/Web/Javascripts/TJavaScriptAsset.php`
**Namespace:** `Prado\Web\Javascripts`

## Overview
TJavaScriptAsset is a utility class for passing JavaScript asset files between PRADO components. It encapsulates the URL of an asset and whether to load it asynchronously. The class renders an HTML script tag via its `__toString()` method.

## Key Properties/Methods

- `getUrl()` / `setUrl($url)` - Gets or sets the asset URL
- `getAsync()` / `setAsync($async)` - Gets or sets whether to load asynchronously
- `getDefer()` / `setDefer($defer)` - Gets or sets the `defer` attribute; the third constructor argument (4.4.0)
- `getIntegrity()` / `setIntegrity($integrity)` - The SRI hash; `null` falls back to `TJavaScript::getScriptIntegrity()`, `false` opts out of integrity
- `__toString()` - Renders the script tag with `async`, `defer`, the CSP nonce, and for a remote URL `integrity` and `crossorigin`; throws `TConfigurationException` (`javascript_script_integrity_required`) for a remote URL without integrity when `TJavaScript::getRequireScriptIntegrity()` is on

## Usage

```php
$asset = new TJavaScriptAsset('/assets/myfile.js', true);
echo $asset; // <script src="/assets/myfile.js" async></script>
```

## See Also

- [TAssetManager](../TAssetManager.md) — Publishes and manages asset files
- [TClientScriptManager](../UI/TClientScriptManager.md) — Registers and renders script assets
