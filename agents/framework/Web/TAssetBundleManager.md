# Web/TAssetBundleManager

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TAssetBundleManager`**

## Class Info
**Location:** `framework/Web/TAssetBundleManager.php`
**Namespace:** `Prado\Web`
**Extends:** `TModule`
**Since:** 4.4.0

## Overview
TAssetBundleManager is the registry of the [TAssetBundle](TAssetBundle.md) definitions of an application. It loads the definitions, applies the overrides of the configuration, resolves a bundle to the bundles to load, and publishes bundle folders with the filters of the bundles that share them.

The manager works without configuration. `TAssetBundleManager::getInstance()` returns the manager that initialized last, else the first configured module of the class, else a new manager that holds the framework packages.

## Configuration

```xml
<module id="bundles" class="Prado\Web\TAssetBundleManager">
	<bundle id="charts" Folder="Application.assets.charts" Requires="jquery">
		<script path="charts.js" />
		<stylesheet path="charts.css" />
		<stylesheet path="charts-print.css" media="print" />
	</bundle>

	<bundle id="jquery" BaseUrl="https://cdn.example.com/jquery/3.7.1">
		<script path="jquery.min.js" integrity="sha384-..." />
	</bundle>

	<bundle id="tinymce" Enabled="false" />
</module>
```

```php
'bundles' => [
	'class' => 'Prado\Web\TAssetBundleManager',
	'bundles' => [
		'charts' => [
			'properties' => ['Folder' => 'Application.assets.charts', 'Requires' => 'jquery'],
			'scripts' => [['path' => 'charts.js']],
			'stylesheets' => [['path' => 'charts.css'], ['path' => 'charts-print.css', 'media' => 'print']],
		],
	],
],
```

`normalizeConfig()` converts XML to the PHP form, and one code path loads it. The attributes of `<bundle>` other than `id` and `class` are `TAssetBundle` properties. The attributes of `<script>` and `<stylesheet>` are [TAssetBundleFile](TAssetBundleFile.md) properties.

The configuration is strict. `TConfigurationException` (`assetbundle_config_invalid`) reports:

- an XML child of the module that is no `<bundle>`, or a child of a bundle that is no `<script>` or `<stylesheet>`; tag names are lowercase
- a PHP key of the module other than `bundles`, or a key of a bundle other than `id`, `class`, `properties`, `scripts`, `stylesheets`
- a bundle or `properties` that is no array, a class that does not exist, and a value of the wrong PHP type

An unknown property throws `TInvalidOperationException` (`component_property_undefined`), and an invalid value throws the exception of its setter. A numeric PHP key is the ID.

## Sources and Precedence

A load that throws leaves the manager without definitions, and the next lookup loads again and throws again. A half-loaded registry never answers.

Definitions load once, on the first lookup (`ensureLoaded()`), in this order:

1. The script and style packages of `TClientScriptManager`, with the result of `fxLoadPradoJavascript` (`importPackages()`).
2. Plugins, through the global event `fxLoadAssetBundles`. The sender is the manager, and a handler calls `addBundle()`.
3. The `<bundle>` elements of the configuration (`configureBundle()`).

| Configured `<bundle>` | Result |
|---|---|
| The ID is new | Defines a bundle |
| The ID exists | Sets the attributes that are present and keeps the others |
| The ID exists, with `<script>` children | Replaces the whole script list; `<stylesheet>` children do the same for styles |
| The ID exists, with a `class` | Replaces the definition with a new bundle of the class |
| The same ID twice in one configuration | The later element merges into the earlier |

## Package Import

| Package | Bundle |
|---|---|
| Script package `name` | ID `name`; its files are the scripts |
| Style package `name` | ID `style:name` (`STYLE_PREFIX`); its files are the stylesheets |
| A name with only a dependency list, such as `morph` | A bundle without files |

- The dependency list of a package, less the package, is `Requires`. The files of a package therefore load after its dependencies, and the dependencies of a dependency load too.
- A package takes files from several folders, as `highlightjs` does, so each imported file has its own `Folder`.
- A script package and a style package can share a name. Registering one does not load the other.
- `getPackageFile($file)` returns the package path of an imported file, such as `prado/prado.js`. `TClientScriptManager` resolves the folder of such a file through `getScriptPackageFolder()` or `getStylePackageFolder()`, so a subclass that overrides them keeps its folders.
- A script package whose name starts with `style:` is not imported, and `registerPradoScript()` throws for it.
- An override that replaces the scripts of a package keeps the error of its stylesheets, and the reverse.
- A package file whose folder key is unknown throws `TInvalidOperationException` (`csmanager_pradostyle_invalid`) when the package, or a bundle that requires it, is resolved. A package file with an invalid path throws `TInvalidDataValueException` (`assetbundle_path_invalid`) then.

## Methods

| Method | Behavior |
|---|---|
| `addBundle(TAssetBundle $bundle)` | Adds a definition. An invalid ID throws `TInvalidDataValueException`; a duplicate ID throws `TInvalidOperationException` |
| `getBundle(string $id): TAssetBundle` | Returns a definition, which can be changed until it is resolved. An unknown ID throws `TInvalidOperationException` (`assetbundle_unknown`) |
| `hasBundle(string $id): bool` | Whether the ID is defined |
| `getBundles(): array` | The definitions by ID |
| `resolve(string $id): TAssetBundle[]` | The enabled bundles to load, each after the bundles it requires, the bundle itself last. Fixes the definitions it looked at, the disabled ones included |
| `getFolderFilters(string $folder, ?TAssetBundle $for = null): array` | The `only` and `except` options a folder is published with. `$for` adds a bundle that is disabled or not held |
| `publishFolder(string $folder, ?TAssetBundle $for = null): array` | Publishes a folder with those filters; returns the published directory and URL. A folder that is no directory throws `TConfigurationException` (`assetbundle_folder_invalid`) |
| `getPackageFile(TAssetBundleFile $file): ?array` | Whether an imported file is a stylesheet, and its package path |

## Resolution

The load order is depth-first: each requirement in its declared order, with its own requirements before it, then the bundle.

| Condition | Result |
|---|---|
| Two bundles require a third | It loads once, at its first place |
| A bundle requires an unknown ID | `TConfigurationException` (`assetbundle_requires_unknown`) naming both IDs |
| Requirements form a cycle | `TConfigurationException` (`assetbundle_requires_cycle`) naming the path, such as `a > b > a` |
| A cycle among imported packages with unchanged requirements | The repeated package is skipped |
| A required bundle is disabled | It is skipped with its requirements; the dependent loads. The disabled bundle is fixed too, so it cannot be enabled afterward |
| A file has no path | `TConfigurationException` (`assetbundle_config_invalid`) |
| A relative file with no `Folder` and no `BaseUrl` | `TConfigurationException` (`assetbundle_source_missing`) |

## Shared Folders

`TAssetManager` publishes a folder into one directory whatever the filters. The enabled bundles without a `BaseUrl` that share a folder therefore publish it with one filter set:

| Filters of the bundles sharing a folder | Result |
|---|---|
| The same patterns, in any order and with repeats | Published with them |
| One bundle has none, or a file names the folder as its own | Published without filters |
| Different, and none is empty | `TConfigurationException` (`assetbundle_filter_conflict`) |

## Plugins

```php
public function fxLoadAssetBundles($sender, $param)
{
	$bundle = new TAssetBundle();
	$bundle->setID('myplugin');
	$bundle->setFolder('MyPlugin.assets');
	$bundle->setRequires('jquery, prado');
	$bundle->addScript('myplugin.js');
	$bundle->addStyleSheet('myplugin.css');
	$sender->addBundle($bundle);
}
```

A handler changes an existing bundle through `$sender->getBundle($id)`. The application configuration applies after the plugins.

## Gotchas

- Two spellings of one directory are one folder: the table of folder users is keyed by `realpath()` (`folderKey()`).
- The table of folder users is built again after a definition is added or resolved. A bundle changed before its first resolution is seen with its new folder and filters when it is resolved.
- The manager snapshots the packages at its first lookup. A test that resets the package caches of `TClientScriptManager` also resets `TAssetBundleManager::$_instances`.
- `resolve()` results are cached per ID. A definition changed before its first resolution takes effect; one changed after throws.
- `getInstance()` before the modules load creates the default manager. A module that initializes later replaces it.

## See Also

- [asset-bundles](asset-bundles.md) — the feature, its compatibility, and its clean-room rule
- [TAssetBundle](TAssetBundle.md), [TAssetBundleFile](TAssetBundleFile.md), [TAssetPosition](TAssetPosition.md)
- [TClientScriptManager](UI/TClientScriptManager.md), [TAssetManager](TAssetManager.md)
- [packages.php](Javascripts/packages.md), [css-packages.php](Javascripts/css-packages.md)
