# Web/TAssetManager

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`TAssetManager`**

## Class Info
**Location:** `framework/Web/TAssetManager.php`
**Namespace:** `Prado\Web`

## Overview
TAssetManager provides a scheme to allow web clients visiting private files that are normally web-inaccessible. It copies files to be published into a web-accessible directory.

## Key Features
- Manages publishing of files and directories to web-accessible locations
- Supports both file and directory publishing with recursive copying
- Implements timestamp checking to ensure published files are up-to-date
- Uses performance mode to skip timestamp checks when appropriate
- Generates hashed paths for published assets to avoid conflicts
- Supports tar file extraction and publishing
- Supports symbolic-link publishing (`LinkAssets`) and timestamp-versioned URLs (`AppendTimestamp`) — @since 4.3.3
- Publishes virtual assets ([IPublishable](./IPublishable.md)) that generate their own content, with [IPublishedCapture](./IPublishedCapture.md) handing back the published path and URL — @since 4.3.3
- Atomic file writes (temp file then rename) via the `Atomic` property so a half-written file never appears at the destination — @since 4.3.3
- Directory publishes gate on a per-source completion marker (`.copied-<sha1>`), so an interrupted publish re-runs instead of being trusted — @since 4.3.3
- Gitignore-style `only`/`except` pattern matching against paths relative to the published root — @since 4.3.3
- `publishCacheKey()` keys the `_published` cache by path + normalized options, so the same path published with different options re-publishes — @since 4.3.3

## Configuration
### XML Format
```xml
<modules>
    <module id="asset" class="Prado\Web\TAssetManager"
        BasePath="Application.assets" BaseUrl="/assets"
        LinkAssets="false" AppendTimestamp="false" TimestampVar="v" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'asset' => [
            'class' => 'Prado\Web\TAssetManager',
            'properties' => [
                'BasePath' => 'Application.assets',
                'BaseUrl' => '/assets',
            ],
        ],
    ],
];
```

### Properties

- `BasePath`: The root directory storing published asset files (default: `'assets'` beside the entry script's directory). Must exist and be writable (`init()` throws `TConfigurationException` otherwise).
- `BaseUrl`: The base URL for accessing the publishing directory.
- `LinkAssets` (bool, default `false`): Publish symbolic links instead of copies — @since 4.3.3.
- `ForceCopy` (bool, default `false`): Copy asset files even if they already exist in the target directory — @since 4.3.3.
- `Atomic` (bool, default `true`): Write published files via a temporary file and rename, so a half-written file never appears at the destination — @since 4.3.3.
- `AppendTimestamp` (bool, default `false`): Append `?{TimestampVar}={mtime}` to every published single-file asset URL for cache-busting — @since 4.3.3.
- `TimestampVar` (string, default `'v'`): Query parameter name used when `AppendTimestamp` is true — @since 4.3.3.
- `HashCallback` (?callable): Custom callback for generating the asset directory hash — @since 4.3.3.
- `BeforeCopy` (?callable): Called before copying each file/directory; return `false` to skip — @since 4.3.3.
- `AfterCopy` (?callable): Called after each file/directory is successfully copied — @since 4.3.3.
- `AssetMap` (array): Mapping from source asset files (keys) to target asset files (values), consulted by `resolveAsset()` — @since 4.3.3.
- `Only` (?array): Glob patterns that file paths must match to be copied — @since 4.3.3.
- `Except` (?array): Glob patterns that exclude files or directories from being copied — @since 4.3.3.
- `CaseSensitive` (bool, default `true`): Whether `Only`/`Except` patterns are case sensitive — @since 4.3.3.
- `FileMode` (?int): Unix permissions for newly published asset files — @since 4.3.3.
- `DirMode` (int): Unix permissions for newly created asset directories; defaults to `Prado::getDefaultDirPermissions()` — @since 4.3.3.

The protected `Published` property (`getPublished()`/`setPublished()`, @since 3.1.6) exposes the published-path cache to subclasses.

## Core Methods
### Initialization
- `init($config)`: Initializes the module with configuration

### Publishing
- `publish($path, $checkTimestamp)`: Publishes a file, a directory (recursively), or a virtual `IPublishable` asset and returns the URL — @since 4.3.3
- `publishFilePath($path, $checkTimestamp)`: Publishes a file or directory and returns the URL; forwards to `publish()`
- `publishVirtual($asset, $checkTimestamp, $options)` (protected): Publishes a virtual [IPublishable](./IPublishable.md) asset that generates its own content under a translated path — @since 4.3.3
- `getPublishedPath($path)`: Returns the published path without actually publishing; accepts an `IPublishable`
- `getPublishedUrl($path)`: Returns the published URL without actually publishing; accepts an `IPublishable`
- `resolveAsset($asset, $sourcePath = null)`: Looks an asset up in `AssetMap` — an exact key match first, then a key that matches a path suffix of the source-qualified asset at a path boundary (`app.js` matches `lib/app.js`, not `myapp.js`). Returns the mapped URL or `null` — @since 4.3.3

Both accessors throw `TInvalidDataValueException` (`assetmanager_filepath_invalid`) for a path that
does not exist, matching `publish()`. A virtual asset whose path is cancelled returns `''`.

`publish()` (and `publishFilePath()`, which forwards to it) takes either a boolean timestamp
flag or an options array; an array implies the timestamp flag from its `forceCopy` key:

| key           | type     | effect                                                        |
|---|---|---|
| `only`        | string[] | glob patterns a file must match to be copied                  |
| `except`      | string[] | glob patterns that exclude a matching file or directory       |
| `caseSensitive` | bool   | whether the patterns are case sensitive; default true         |
| `beforeCopy`  | callable | `fn($src, $dst): bool` called per file; return false to skip  |
| `afterCopy`   | callable | `fn($src, $dst): void` called after a file is copied          |
| `forceCopy`   | bool     | copy even when the destination already exists                 |
| `atomic`      | bool     | write via a temp file then rename; defaults to `Atomic`       |

Pattern matching is gitignore-style: a pattern without a slash matches the file name at
any depth (`*.js` matches `js/app.js`); a pattern with a slash is anchored to the path
relative to the published root and `*` does not cross directory separators
(`js/*.js` matches `js/app.js` but not `js/sub/app.js`).

A string path is copied; an [IPublishable](./IPublishable.md) generates its own content
under a translated file name (a file written atomically, or a directory the asset
populates, gated by a completion marker). An [IPublishedCapture](./IPublishedCapture.md)
asset receives its published path and URL after writing. A virtual asset whose
`getAssetFilePath()` returns `null` cancels publishing and `publish()` returns `''`.

### Directory Operations
- `copyDirectory($src, $dst, $options, $basePath = null, &$visited = [])`: Copies a directory recursively to a destination
- `copyFile($src, $dst, $options)`: Copies a file to a directory with timestamp checking
- `publishTarFile($tarfile, $md5sum, $checkTimestamp)`: Publishes a tar file by extracting it

`copyDirectory()` hands each file to `copyDirectoryFile()`, honors its `atomic` option (default `Atomic`) by writing each file through a temporary file, and matches patterns against the path relative to the published root.
`except` patterns also prune whole sub-directories; `only` filters files and never prunes
a directory, so nested matching files remain reachable. A non-root sub-directory whose
entire contents are filtered out is removed rather than left empty, while a directory
that is empty in the source is preserved. Directory symlinks are followed once; a
realpath already visited is skipped so a symlink cycle cannot loop forever. Dotfiles are
not skipped globally; only `.svn`/`.git`/`.github`/`.claude` (`PATH_COPY_EXCEPTIONS`)
and `DIRECTORY_COMPLETE_MARKER_PREFIX` (`.copied-`) entries are excluded by name.

A tar publish extracts the contents, copies the checksum file, and writes a completion
marker last, so the marker appears only once the publish is complete. — @since 4.3.3

| condition | result |
|---|---|
| marker absent, or older than the checksum file | the tar extracts |
| marker present and at least as new as the checksum file | the extraction is skipped |
| `deployTarFile()` returns false | `TIOException` (`assetmanager_tarfile_extract_failed`); no marker, so a later call retries |

The published checksum file does not gate the extraction. It is the same file at the same
hashed path that `publish()` produces for that checksum on its own, so a copy of it says
nothing about whether the contents were ever extracted. The marker is keyed by the checksum
file path (`directoryCompleteMarker()`), so two tars whose checksums share a published
directory each keep their own. `publishTarFile()` also accepts an options array; beyond the
publishing options it configures the [TTarFileExtractor](../IO/TTarFileExtractor.md)
(`atomic`, `strict`, `conflictMode`, `dirMode`, `fileMode`). The tar cache entry is
namespaced (`tar:<md5>`), so publishing the checksum file as a plain file does not share
the directory's cache entry.

### Link and Symlink Utilities (@since 4.3.3)
- `symlink($target, $link)` (protected): Isolated `@symlink()` call so link-failure recovery is testable.
- `relativeSymlinkTarget($target, $link)` (protected): Computes the link target relative to the directory containing the link, so the asset tree resolves after it moves to a different absolute root and the target does not embed the absolute source path. When the paths share no common root (e.g. different Windows drive letters), the absolute target is returned.
- `validateSymlinks($path = null, $remove = true)`: Validates symlinks, optionally removing broken ones. A symlink returns `bool` (true when its target exists), a directory returns `int` (the number of broken links found, scanned recursively — directory symlinks are validated but not descended into, so the walk stays within the asset tree), anything else returns `null`. Defaults to `BasePath`.

### Internal Location and Cache Helpers (@since 4.3.3)
- `publishedLocation($path, $isDir, $fileName)` (protected): Hashed directory, destination, and URL shared by the virtual and non-virtual publish routes.
- `directoryCompleteMarker($sourcePath)` (protected): `.copied-<sha1(sourcePath)>` completion marker, unique per source even under a crc32 collision.
- `writeAtomic($dst, $writer)` (protected): Generates or copies content into a temp file colocated with the destination, then renames it into place; removes the temp file whether the writer throws or the move fails.
- `publishCacheKey($path, $options)` (protected): With no options the key is the path itself (prior behavior); distinct option sets receive distinct keys (`path#<sha1>` of the serialized, object-id-normalized, sorted options) so the same path published with different options re-publishes.
- `getBasePathDirect()` / `setBasePathDirect($value)`, `getBaseUrlDirect()` / `setBaseUrlDirect($value)`, `getPublishedDirect(): array` / `setPublishedDirect(array $value)` (protected): Direct, unvalidated accessors of the private state for subclasses (Self-Encapsulation per UAP).

## Subclass Extension Points
A subclass overrides these instead of re-implementing the surrounding machinery:

| Method | Overriding it changes |
|---|---|
| `copyDirectoryFile($srcPath, $dstPath, $relativePath, $options)` | how one file of a directory publish is handled, keeping the walk, the visited-path cycle guard, `PATH_COPY_EXCEPTIONS`, the marker exclusion, and the directory creation — @since 4.3.3 |
| `deployTarFile($path, $destination)` | how a tar archive is extracted; return false or throw to report failure. The options array arrives as a third argument, which an override may declare as `array $options = []` or omit |
| `publishVirtual($asset, $checkTimestamp, $options)` | how a virtual asset is written, including its completion marker and permissions — @since 4.3.3 |
| `virtualAssetPath($asset)` | the path an `IPublishable` publishes under, leaving `virtualAssetTarget()` to resolve the location — @since 4.3.3 |
| `virtualAssetTarget($asset)` | how a virtual path resolves to its hashed destination and URL without writing anything — @since 4.3.3 |
| `publishedLocation($path, $isDir, $fileName)` | the hashed directory, destination, and URL of any published path |
| `writeAtomic($dst, $writer)` | how an atomic file write is staged and renamed — @since 4.3.3 |
| `publishCacheKey($path, $options)` | the `_published` cache key for a path and its options — @since 4.3.3 |
| `matchFilePattern($path, $only, $except, $caseSensitive)` | how `only`/`except` combine for one path (except wins) — @since 4.3.3 |
| `matchesAnyPattern($path, $patterns, $caseSensitive)` | the gitignore-style glob matching rules — @since 4.3.3 |
| `relativeSymlinkTarget($target, $link)` | the target stored in a published symbolic link — @since 4.3.3 |
| `hash($path)` | the asset sub-directory name |
| `symlink($target, $link)` | how a linked asset is created |
| `setAppAssetManager()` | how the module registers itself with the application during `init()` — @since 4.3.3 |

Symlink publication retains the original existence guards. If a concurrent publisher creates any filesystem entry while `symlink()` reports failure, an `lstat()` check treats that entry as the completed publication; the original failure is rethrown only when the destination remains absent. `ForceCopy` unlinks an existing file or link before re-linking.

`copyFile()` matches patterns against the file's basename, creates the destination directory only after the pattern filters and the `beforeCopy` veto pass, and applies `ForceCopy` to both the linked and copied branches.

## LinkAssets Security Implications (@since 4.3.3)
Setting `LinkAssets` to true publishes each asset as a symbolic link to its original source file instead of a copy:

- A published link targets the source path relative to the link, so it resolves after the asset tree moves to a different absolute root and does not embed the absolute source path. A client that reads the link still learns the relative location of the source.
- The web server must be configured to follow symbolic links to serve a linked asset (Apache `Options +FollowSymLinks`, or the narrower `+SymLinksIfOwnerMatch`). Enabling link following on the assets directory widens what the server serves from there; a process that can write into the assets directory can plant a link to any file the server may read, escaping the web root.
- A linked asset shares the source file's content, modification time, and permissions. `AppendTimestamp` reflects the source mtime.
- There is no isolated copy. Editing the source changes the served asset immediately; deleting the source leaves a dangling link that fails to serve. `validateSymlinks()` checks one link or sweeps the publishing directory, removing broken links.
- Refreshing a stale link requires `ForceCopy`, which unlinks and recreates the link. Without it an existing link is left in place.

Use LinkAssets only when the source tree is trusted and the web server's symlink following is scoped to the assets directory. Prefer copy publishing for untrusted or mixed-content source directories.

`Prado\Test\Unit\Web\TAssetManagerTest` is written against `getTestClass()` and
`newAssetManager()`, so a subclass test extends it and overrides those two methods to run the
whole suite against the subclass.

## Internals
- Uses `hash()` method to generate CRC32 hashes for paths; the hash mixes the framework version (so an upgrade republishes) and a `|1` discriminator when `LinkAssets` is set
- Maintains a `_published` array to cache published asset paths, keyed by `publishCacheKey()`
- Supports performance mode optimization where timestamp checks are skipped; a directory publish is considered complete when its `.copied-` marker is present (when `Atomic` is on), or when the destination directory exists
- Implements directory traversal with filtering of `.svn`, `.git`, `.github`, `.claude`, and `.copied-` marker entries
- Uses default file/directory permissions from [Prado](../Prado.md)::getDefault{Dir,File}Permissions()

## Exception Handling
- [TConfigurationException](../Exceptions/TConfigurationException.md): Thrown when BasePath is invalid or not writable
- [TInvalidDataValueException](../Exceptions/TInvalidDataValueException.md): Thrown for invalid file paths, tar checksums, or a source directory that cannot be opened (`assetmanager_source_directory_invalid`)
- [TIOException](../Exceptions/TIOException.md): Thrown for an invalid tar file, and for a tar extraction that fails

## Change Log
- 4.3.3 — `getPublishedPath()`/`getPublishedUrl()` throw `assetmanager_filepath_invalid` for a path that does not resolve instead of hashing every missing path to one directory.
- 4.3.3 — `publishTarFile()` writes the completion marker and copies the checksum after extraction, throws `assetmanager_tarfile_extract_failed` on a failed extraction, and caches under a `tar:` key.
- 4.3.3 — `validateSymlinks()` falls back to `rmdir()` when `unlink()` fails on a broken directory link (Windows).
- 4.3.3 — `copyDirectory()` honors its `atomic` option and the `Atomic` property and writes each file of a published directory through a temporary file; the files were always copied in place.
