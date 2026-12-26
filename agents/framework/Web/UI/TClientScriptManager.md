# Web/UI/TClientScriptManager

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TClientScriptManager`**

## Class Info
**Location:** `framework/Web/UI/TClientScriptManager.php`
**Namespace:** `Prado\Web\UI`

## Overview
TClientScriptManager manages JavaScript and CSS stylesheets for a page. It supports registering PRADO script libraries, custom scripts, stylesheets, hidden fields, callback/postback controls, default buttons, and focus controls. Scripts can be rendered in the head, at the beginning of the form, or at the end of the form.

## Key Properties/Methods

- `RequiresHead` - Whether THead is required for CSS/JS rendering
- `registerBundle($id)` - Registers an asset bundle by ID, with the bundles it requires first; a second registration does nothing; records a caching action that `TOutputCache` replays (4.4.0). See [Asset Bundles](#asset-bundles)
- `registerPradoScript($name)` - Registers the bundle of a PRADO JavaScript library; a name without a dependency list throws `TInvalidOperationException` (`csmanager_pradoscript_invalid`)
- `registerPradoStyle($name)` - Registers the bundle `style:<name>` of a PRADO CSS library; a name without a dependency list throws `TInvalidOperationException` (`csmanager_pradostyle_invalid`)
- `getBundleManager()` - The [TAssetBundleManager](../TAssetBundleManager.md) of the application (4.4.0)
- `getCallbackScriptList()` / `getCallbackStyleSheetList()` - The scripts and stylesheets of the page for a callback response: a URL, or an array with `url` and the attributes `integrity`, `async`, `defer`, `media`, `timestamp`; a remote file without integrity throws when integrity is required (4.4.0)
- Outside Debug mode both serve the minified copy of each package file, `name.min.js` or `name.min.css`, which `minifiedPackageFile()` writes once into the published folder with `TJavaScript::getMinifier()` or `TStyleSheetHelper::getMinifier()` (CSS since 4.4.0)
- `registerScriptFile($key, $url)` - Registers a JavaScript file within the form
- `registerHeadScriptFile($key, $url, $async)` - Registers a JavaScript file in the page head
- `registerStyleSheetFile($key, $url, $media)` - Registers a CSS file; `renderStyleSheetFiles()` and `renderStyleSheets()` render through [TStyleSheetHelper](../Javascripts/TStyleSheetHelper.md) with the CSP nonce and, for remote files, SRI (4.4.0)
- `registerBeginScript($key, $script)` - Registers JavaScript at the beginning of the form
- `registerEndScript($key, $script)` - Registers JavaScript at the end of the form
- `registerHiddenField($name, $value)` - Registers a hidden field; hidden fields render as `type="text"` inputs (#642) inside a `data-prado-dirty-ignore` container; the `id` of a field is its name; an array value renders one `name[]` input per element, and only the first carries the `id`
- `registerDefaultButton($panel, $button)` - Registers a default button for a panel
- `registerFocusControl($target)` - Registers a control to receive default focus
- `getPradoScriptAssetUrl($folder)` / `getPradoScriptAssetPath($folder)` - Published URL and path of a script library folder (`prado`, `jquery`, `jquery-ui`, `tinymce`, ...); a key that names no folder throws `TInvalidOperationException`
- `getCallbackReference($callbackHandler, $options)` - Returns JavaScript for callback request

## New in 4.3.3 (static methods)

- `static getPradoScriptsFolders(): array` — Returns the map of package base keys to PRADO namespace paths used by `ensurePradoJavascript`.
- `static ensurePradoJavascript(): void` — Ensures JavaScript packages are loaded. Raises the global event `fxLoadPradoJavascript` to allow plugins to extend the package system. Called internally by `registerPradoScript`.
- `static loadPradoJavascript(): array` — Loads and returns `[folders, scripts, dependencies]` from the packages file.

## Asset Bundles

`registerBundle()` resolves the bundle with `TAssetBundleManager::resolve()` and registers the files of each listed bundle once.

| Step | Method | Result |
|---|---|---|
| Plan | `planBundleScripts()` | Per bundle: head or form, whether `async` is kept, whether `defer` is kept |
| Stylesheets | `registerBundleStyleSheets()` | `registerStyleSheetFile($url, $url, $media)` per stylesheet |
| Scripts | `registerBundleScripts()` | `registerScriptFile($url, $url)`, or a `TJavaScriptAsset` in the head list |
| URL | `getBundleFileUrl()` | Absolute path, `AssetMap` URL, `BaseUrl`, or the published folder; outside Debug mode the minified copy; the timestamp of `AppendTimestamp` |

- **Head:** a bundle with `Position="Head"`, and each bundle it requires, registers its scripts in the head. A script rendered in the head is not rendered again in the form.
- **Async and defer:** a script that another registered bundle requires renders without `async`. It keeps `defer` only when every script of its dependents is deferred and not `async`. A later registration removes attributes and never adds them. The inline scripts of the controls run while the page is parsed, so the framework packages have neither attribute.
- **Integrity:** the `Integrity` of a remote file is registered in `TJavaScript` or `TStyleSheetHelper` for its URL, unless the URL has one registered.
- **Folders:** a folder that bundles share with filters is published through `TAssetBundleManager::publishFolder()`; any other folder through `getPackagePathUrl()`, as the packages are.
- `ensurePradoStyles()`, `loadPradoStyles()`, `getPradoStylePackages()`, `getPradoStyles()`, `getPradoStylesFolders()` are the static accessors of the style packages (4.4.0).

## JavaScript Package System

Packages are defined in `PACKAGES_FILE` (`Web/Javascripts/packages.php`). Each package specifies folders, named JS file collections, and a dependency map. When `ensurePradoJavascript` is called it raises `fxLoadPradoJavascript` (feed-forward pattern) so behavior attachments can register additional packages.

## See Also

- [TPage](./TPage.md)
- [TJavaScript](../Javascripts/TJavaScript.md)
- [asset-bundles](../asset-bundles.md), [TAssetBundleManager](../TAssetBundleManager.md)
- [ICallbackEventHandler](./ActiveControls/ICallbackEventHandler.md)

(End of file - total 29 lines)
