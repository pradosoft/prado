# Web/asset-bundles

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`asset-bundles`**

**Since:** 4.4.0

## Purpose

An asset bundle is a named set of scripts, stylesheets, and the folder they are in, with the bundles it requires. A page or control registers the bundle by its ID. PRADO publishes the folder, loads the required bundles first, and renders the tags.

Bundles generalize the script and style packages of `packages.php` and `css-packages.php`. Each package is a bundle; the package names and API keep working.

## Clean Room

PRADO contains no Yii code. The bundle classes were written from a requirements specification in PRADO terms and from PRADO's own source. The specification came from the published prose guides of Yii 2 and Yii 3, read by separate agents that reported behavior without code.

- A contributor to these classes works from this documentation and PRADO's source, and does not open or recall Yii source.
- Names, configuration, and algorithms are PRADO's own.
- A change to the resolver, the publishing, or the configuration is compared with the Yii 2 and Yii 3 asset classes by an isolated reviewer that reports a verdict per method, without code. A part found near-verbatim or adapted is rewritten.

## Classes

| Class | Role |
|---|---|
| [TAssetBundle](TAssetBundle.md) | One bundle definition |
| [TAssetBundleFile](TAssetBundleFile.md) | One script or stylesheet of a bundle, with its tag attributes |
| [TAssetBundleManager](TAssetBundleManager.md) | The registry: loads, overrides, and resolves bundles, and publishes shared folders |
| [TAssetPosition](TAssetPosition.md) | `Head`, `Form` |

## How the Pieces Connect

| Piece | Part in bundles |
|---|---|
| `packages.php`, `css-packages.php`, `fxLoadPradoJavascript` | Imported as bundles at the manager's first lookup |
| `fxLoadAssetBundles` | A plugin adds bundles with scripts and styles |
| `TAssetBundleManager` configuration | The application defines, overrides, disables, or moves a bundle to a CDN |
| [TClientScriptManager](UI/TClientScriptManager.md) `registerBundle()` | Resolves the bundle, computes each file URL, registers scripts and stylesheets, and records the action that `TOutputCache` replays |
| `registerPradoScript()`, `registerPradoStyle()` | Register the bundle of the package, after the same name checks as before |
| `TClientScript.Bundles` | Registers bundles from a template in `onPreRender` |
| [TAssetManager](TAssetManager.md) | Publishes, links, filters, and maps files. `AssetMap` and `AppendTimestamp` apply to bundle files |
| `TJavaScript`, `TStyleSheetHelper` integrity registries | Hold the `Integrity` of a remote bundle file, unless the URL has one registered |
| [TActivePageAdapter](UI/ActiveControls/TActivePageAdapter.md), `ajax3.js` | Send and load the attributes of the files a callback registers |

## Registration

```php
$this->getPage()->getClientScript()->registerBundle('charts');
```

```xml
<com:TClientScript Bundles="charts, maps" />
```

- A second registration of a bundle does nothing.
- Styles go through `registerStyleSheetFile()`. A bundle registered before `OnPreRenderComplete` renders before the theme's CSS, so a theme overrides it.

## File URLs

For each script and stylesheet, in this order:

1. An absolute `Path` is used as given.
2. A path mapped by `TAssetManager.AssetMap` uses the mapped URL as given. `resolveAsset()` looks it up with the file's folder.
3. With the bundle's `BaseUrl`, the URL is `BaseUrl` joined with `Path`.
4. Otherwise the file's folder is published, and the URL is the published folder joined with `Path`. Outside Debug mode the file is its minified copy, `name.min.ext`. `AppendTimestamp` adds the file time.

A query and fragment of a relative `Path` stay on the URL, after the timestamp, and take no part in finding the file. A folder that is no directory, or a file that is not in its folder, throws `TConfigurationException` in every application mode.

A folder is published only when a bundle that uses it is registered or `getFileUrl()` is called.

## Callbacks

A callback can register a bundle that the page did not load. `TClientScriptManager::getCallbackScriptList()` and `getCallbackStyleSheetList()` give the lists of the response:

| File | Entry in the list |
|---|---|
| No attributes | The URL string |
| Any attribute | An object: `url`, and those of `integrity`, `async`, `defer`, `media`, `timestamp` that apply |

- `ajax3.js` accepts both forms, compares by the `url` as the browser resolves it, and sets `crossorigin` and `integrity` before `src` or `href`. It reads only the known attributes of an entry, and refuses an entry whose `integrity` is no string.
- Scripts load in list order, each after the one before it has loaded or failed. A script with `async` does not hold back the next one, nor the actions of the callback.
- A script counts as loaded once it has loaded. A second callback that needs a script that is loading waits for it. A script that failed is requested again by the next callback that needs it.
- `timestamp` names the `TimestampVar` parameter of the URL. A script whose URL differs from a loaded one only in that parameter is not loaded again: running a library twice in an open page resets its state.
- A stylesheet with no `media` loads for all media, as in a page render.
- `RequireIntegrity` and `RequireStyleIntegrity` apply to the lists: a remote file without integrity throws, as its tag does in a page render.

## Compatibility

- `registerPradoScript()`, `registerPradoStyle()`, `getPradoPackages()`, `getPradoScripts()`, `getPradoScriptsFolders()`, `getPradoScriptAssetUrl()`, `getPradoScriptAssetPath()`, `TClientScript.PradoScripts`, `TStyleSheet.PradoStyles`, and `fxLoadPradoJavascript` keep their signatures and exceptions.
- With no configuration, every framework package resolves to the same URLs as before. The order is the same except for `htmlarea5`, which loads `tinymce.js` before `htmlarea5.js`.
- A package that its own dependency list omits loads its files after its dependencies. The dependencies of a dependency load too.

## Not Included

| Feature | Reason |
|---|---|
| Compiling Less, Sass, or TypeScript | Runs external programs during a request. A build step does this |
| Combining files | Little gain over HTTP/2, and it complicates integrity and callbacks |
| Export for webpack or other bundlers | No PRADO user need is known |
| Changing a registered bundle per page | Results depend on call order. Define a second bundle |
| Conditional comments | No supported browser reads them |

## Tests

| Subject | Test |
|---|---|
| Classes | `tests/unit/Web/TAssetBundleFileTest.php`, `TAssetBundleTest.php`, `TAssetBundleManagerTest.php` |
| Registration, package URLs, positions, attributes, callback lists | `tests/unit/Web/UI/TClientScriptManagerBundlesTest.php` |
| Callback loader | `tests/js/activecontrols/assetmanager.test.js` |
| Page render and callback in the browsers, under a CSP nonce | `tests/playwright/web/HttpHeaders/TAssetBundleTestCase.spec.js` |

`Prado\Test\Unit\Harness\Traits\TAssetBundleFixtureTrait` gives a test a real asset manager and source folders in a temporary directory.

## See Also

- [TAssetManager](TAssetManager.md)
- [TClientScriptManager](UI/TClientScriptManager.md)
- [packages.php](Javascripts/packages.md), [css-packages.php](Javascripts/css-packages.md)
- [TJavaScriptAsset](Javascripts/TJavaScriptAsset.md)
