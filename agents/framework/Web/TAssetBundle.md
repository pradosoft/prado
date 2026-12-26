# Web/TAssetBundle

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TAssetBundle`**

## Class Info
**Location:** `framework/Web/TAssetBundle.php`
**Namespace:** `Prado\Web`
**Extends:** `TApplicationComponent`
**Since:** 4.4.0

## Overview
TAssetBundle is a named set of scripts and stylesheets, the folder they are in, and the bundles it requires. A page or control registers the bundle by its ID. PRADO publishes the folder, loads the required bundles first, and renders the tags. See [asset-bundles](asset-bundles.md) for the whole feature.

## Properties

| Property | Type | Meaning |
|---|---|---|
| `ID` | string | Unique name. [TAssetBundleManager](TAssetBundleManager.md) accepts letters, digits, `.`, `-`, `_` (`ID_PATTERN`). An imported package keeps its name |
| `Folder` | string | Source folder in namespace form. It is published whole, less the filters |
| `BaseUrl` | string | `http`, `https`, `//host`, or `/path` URL the files are relative to, without a query, fragment, or `..` segment. When set, nothing is published and no `Folder` is used |
| `Requires` | string[] | IDs of the bundles loaded first; a string separates them with commas or spaces |
| `Position` | [TAssetPosition](TAssetPosition.md) | Where the scripts render. Default `Form` |
| `Only`, `Except` | ?string[] | Filters passed to `TAssetManager::publish()`; a string separates patterns with commas, and a repeated pattern counts once |
| `Enabled` | bool | Default true. False loads neither the files nor the requirements |
| `Scripts`, `StyleSheets` | [TAssetBundleFile](TAssetBundleFile.md)[] | The files, in load order. A setter replaces the list; `addScript()` and `addStyleSheet()` append |

A file is given as a `TAssetBundleFile`, a path, or an array of file properties. A setter also takes one file, or a string of paths separated by commas. Any other value throws `TInvalidDataValueException` (`assetbundle_file_invalid`), and a list item that is no string or number throws `assetbundle_list_invalid`.

## Methods

- `getFolderPath(): ?string` - The directory of `Folder`. A folder that is no namespace is the directory as given.
- `combineBaseUrl($path): string` - `BaseUrl` joined with a relative path.
- `getFileUrl($path): string` - URL of any file of the bundle, such as an image. Order: an absolute URL as given, the `AssetMap` URL, `BaseUrl` and the path, else the published folder and the path. Publishes the folder when needed, with the filters of this bundle and of the bundles that share the folder, also for a disabled bundle or one no manager holds. An invalid path throws `TInvalidDataValueException`. `TConfigurationException` reports a bundle with neither `Folder` nor `BaseUrl` (`assetbundle_source_missing`), a folder that is no directory (`assetbundle_folder_invalid`), and a filter conflict.
- `getManager()` / `setManager()` - The manager that holds the bundle. `addBundle()` sets it once.
- `getIsResolved()` / `markResolved()` - `TAssetBundleManager::resolve()` fixes a definition and its files.

## Fixed Definitions

Every page and control of a request shares the definitions. A definition is fixed once the manager resolves it: a setter called later throws `TInvalidOperationException` (`assetbundle_unchangeable`). `ID` is fixed once a manager holds the bundle. Configure a bundle before the first registration that needs it.

## Usage

```php
$bundle = new TAssetBundle();
$bundle->setID('charts');
$bundle->setFolder('Application.assets.charts');
$bundle->setRequires('jquery');
$bundle->addScript('charts.js');
$bundle->addStyleSheet(['path' => 'charts-print.css', 'media' => 'print']);
TAssetBundleManager::getInstance()->addBundle($bundle);

$logo = $bundle->getFileUrl('img/logo.png');
```

A bundle without files groups its requirements under one name.

## Gotchas

- The published folder is readable by every visitor. A bundle folder holds only public files.
- `BaseUrl` wins over a file's own `Folder`.
- `getFileUrl()` adds no minified copy and no timestamp.

## See Also

- [TAssetBundleManager](TAssetBundleManager.md), [TAssetBundleFile](TAssetBundleFile.md), [TAssetPosition](TAssetPosition.md)
- [TClientScriptManager](UI/TClientScriptManager.md) — `registerBundle()`
