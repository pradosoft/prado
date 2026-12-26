# Web/TAssetBundleFile

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TAssetBundleFile`**

## Class Info
**Location:** `framework/Web/TAssetBundleFile.php`
**Namespace:** `Prado\Web`
**Extends:** `TComponent`
**Since:** 4.4.0

## Overview
TAssetBundleFile is one script or stylesheet of a [TAssetBundle](TAssetBundle.md), with the attributes of its tag.

## Properties

| Property | Applies to | Meaning |
|---|---|---|
| `Path` | both | Path relative to the bundle, with an optional query and fragment, or an absolute `http`, `https`, or `//host` URL |
| `Folder` | both | Source folder of this file in namespace form, when it differs from the bundle's |
| `Integrity` | both | Subresource Integrity value of a remote file: one or more `sha256`, `sha384`, or `sha512` hashes separated by spaces |
| `Async`, `Defer` | scripts | Boolean attributes |
| `Media` | stylesheets | Media query. Default `''`, all media |

The constructor takes a path, or an array of property names and values: `new TAssetBundleFile(['path' => 'a.js', 'defer' => true])`.

## Path Rules

`setPath()` and `isValidPath()` accept a relative path or an `http`, `https`, or `//host` URL. A path throws `TInvalidDataValueException` (`assetbundle_path_invalid`) when it:

- is empty, or starts with a single `/`
- is relative and has a segment of two or more dots anywhere, its query and fragment included (`hasParentSegment()`); the dots, separators, and spaces count plain and percent-encoded (`%2e`, `%2f`, `%5c`, `%20`), and spaces around the dots are ignored
- is a URL with a `..` segment before its query
- has a backslash or a control character
- is relative and has a colon before its query, as another URL scheme has (`javascript:`, `data:`, `file:`), or as `v1:a.js` and `dir/a.js::$DATA` have
- is an absolute URL without a host

`getIsAbsolute()` is true for the URLs, which are used as given.

A relative path splits at its first `?` or `#` (`splitPath()`): `getFilePath()` is the file below the folder, and `getPathSuffix()` is the query and fragment. Only the file part reaches the file system, the `AssetMap`, the minified copy, and the timestamp. The suffix is added to the URL last.

## Gotchas

- `Integrity` is rendered only for a remote URL (`THttpUtility::isLocalUrl()`). An integrity that `TIntegrityManager` registered for the URL takes precedence.
- A script that another registered bundle requires loses `async`, and loses `defer` unless its dependents are deferred. See [TClientScriptManager](UI/TClientScriptManager.md).
- A setter throws `TInvalidOperationException` (`assetbundle_unchangeable`) once the bundle is resolved.
- A file can be created without a path. `TAssetBundleManager::resolve()` throws `TConfigurationException` for it.
- A path names the file as it is on disk. A percent-encoded name, such as `my%20file.js`, is looked up under that name.

## See Also

- [TAssetBundle](TAssetBundle.md), [TAssetBundleManager](TAssetBundleManager.md)
