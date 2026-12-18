# Util/TComposerReflection

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TComposerReflection`**

## Class Info
**Location:** `framework/Util/TComposerReflection.php`
**Namespace:** `Prado\Util`
**Extends:** [`TComponent`](../TComponent.md)
**Since:** 4.3.3

## Overview
`TComposerReflection` reads the Composer metadata of the running project. It merges the `installed.json` manifest of every vendor directory registered with `Composer\Autoload\ClassLoader::getRegisteredLoaders()` into one map of installed packages (indexed by package name) and exposes each package's manifest, its `extra` data, and its install path. All accessors are static; the class is not instantiated.

[`TApplicationConfiguration`](../TApplicationConfiguration.md) uses it to discover Composer-installed Prado extensions (`extra.prado.class`), replacing its own deprecated package scanning. [`TApplicationComponent`](../TApplicationComponent.md) compares `getInstalledManifestsTime()` with a cache timestamp to invalidate caches derived from the installed packages.

## Constants

| Constant | Value | Description |
|---|---|---|
| `COMPOSER_INSTALLED_CACHE` | `'prado:composer:installedpackages'` | Application-cache key of the installed-packages map. |
| `EXTRA_PRADO` | `'prado'` | Composer `extra` sub-array that namespaces a package's Prado settings (`extra.prado.*`). |

## Methods

| Method | Description |
|---|---|
| `static getInstalledPackages(): array` | All installed package manifests, indexed by package name. Loaded once per process and held in a private static; the first call uses the application cache when one exists. |
| `static getPackage(string $name): ?array` | Manifest of one package, or `null` when it is not installed. |
| `static getExtra(string $name, ?string $key = null): mixed` | The package's whole `extra` array (`$key === null`), or the single `extra` field `$key`; `null` when the package or field is absent. |
| `static getPradoExtra(string $name, ?string $key = null): mixed` | Same as `getExtra()`, scoped to the `extra.prado` sub-array. |
| `static getPackagePath(string $name): ?string` | Absolute install path from Composer's `InstalledVersions` runtime (`realpath()`-resolved when possible); `null` when the package is not installed. Base directory for package-relative file references. |
| `static getInstalledManifestsTime(): ?int` | Newest `filemtime()` across the registered `installed.json` files; `null` when none exists. Changes whenever packages are installed, updated, or removed. |
| `static flushInstalledPackages(): void` | Clears the in-process map so the next read reloads it (does not clear the application cache entry). |

### Protected hooks (overridable, used for testing)
- `static loadInstalledPackages(): array` — reads the application cache (`Prado::getApplication()->getCache()`) under `COMPOSER_INSTALLED_CACHE`; on a miss, merges every vendor `composer/installed.json` (`packages` list, keyed by `name`) and stores the result with a [`TChainedCacheDependency`](../Caching/TChainedCacheDependency.md) of one [`TFileCacheDependency`](../Caching/TFileCacheDependency.md) per manifest, so the cache expires when Composer rewrites a manifest.
- `static readManifest(string $file): array` — `json_decode` with `JSON_THROW_ON_ERROR`; throws `\JsonException` on invalid JSON.
- `static newFileCacheDependency(string $file): ?ICacheDependency` — returns a `TFileCacheDependency`; return `null` to skip the dependency.

## Usage
```php
use Prado\Util\TComposerReflection;

$class = TComposerReflection::getPradoExtra('vendor/package', 'class'); // extra.prado.class
$dir   = TComposerReflection::getPackagePath('vendor/package');
foreach (array_keys(TComposerReflection::getInstalledPackages()) as $name) { /* ... */ }
```

## Gotchas
- The in-process map is never refreshed automatically; call `flushInstalledPackages()` after changing the installed set within one process.
- Without an application cache, every process re-reads all `installed.json` files once.
