# IO/TTarFileExtractor

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TTarFileExtractor`**

## Class Info
**Location:** `framework/IO/TTarFileExtractor.php`
**Namespace:** `Prado\IO`
**Since:** 3.0; most of the API below is `@since 4.3.3`. Not a `TComponent`.

## Overview
Extracts files from TAR archives. Supports uncompressed, gzip, bzip2, and LZMA-compressed archives as local files or remote URLs. Since 4.3.3 it also offers atomic extraction, restore on failure, URL download, conflict modes, manifest inspection, mode overrides, a configurable exception class, and Zip Slip and symlink defense. Every failure goes through `_error()`, which throws `ExceptionClass` (default `\Exception`); `extract()` returns true on success.

## Supported Formats

| Format | Extension | Requirement |
|--------|-----------|-------------|
| Uncompressed | `.tar` | — |
| Gzip | `.tar.gz`, `.tgz` | `zlib` PHP extension or `gunzip`/`gzip` CLI |
| Bzip2 | `.tar.bz2`, `.tbz2` | `bz2` PHP extension or `bunzip2`/`bzip2` CLI |
| LZMA | `.tar.xz`, `.txz` | `xzdec` or `xz` CLI command |

Format is detected from magic bytes; the file extension is the fallback. Remote URLs (`http://`, `https://`, `ftp://`) are downloaded to a temp file before extraction. A command-line decompression that exits with an error or writes nothing is reported, not extracted.

## Basic Usage

```php
$extractor = new TTarFileExtractor('/path/to/archive.tar.gz');
$extractor->extract('/destination/directory');

// With options:
$extractor->setAtomic(true);
$extractor->setConflictMode(TTarFileExtractor::CONFLICT_SKIP);
$extractor->setStrict(false);  // skip (don't throw) on security violations
$extractor->extract('/destination/directory');

// Inspect without extracting:
$manifest = $extractor->getManifest();
```

`extract($destPath = '')` extracts to the current directory when the path is empty. A destination that climbs above the root (`/../tmp`) names the path below the root (`/tmp`), as the filesystem resolves it. The protected `extractModify($destPath, ?$removePath)` is the core: a subclass calls it to strip a path prefix from every entry.

## Configuration Properties (@since 4.3.3)

| Property | Default | Description |
|----------|---------|-------------|
| `Atomic` | `false` | Two-phase extract: stage to temp dir first, then merge into destination |
| `ConflictMode` | `CONFLICT_OVERWRITE` | What to do when a destination file already exists; int constant or callable |
| `Strict` | `true` | When `true`, security violations throw; when `false`, they are skipped and recorded |
| `DirModeOverride` | `null` | UNIX mode applied to all extracted directories (overrides archive); falls back to `Prado::getDefaultDirPermissions()` for intermediate parents |
| `FileModeOverride` | `null` | UNIX mode applied to all extracted files (overrides archive) |
| `UrlTimeout` | `6.0` | Seconds to wait when downloading a remote archive |
| `RetainTempFile` | `false` | Keep temp file between `getManifest()` and `extract()` calls on the same archive |
| `ExceptionClass` | `\Exception` | Class `_error()` throws, built with one message argument; an empty, missing, or incompatible class falls back to `\Exception` at throw time |

`TarPath` is read-only (`getTarPath()`); the setters return `$this` for chaining.

## Conflict Mode Constants (@since 4.3.3)

| Constant | Value | Behavior |
|----------|-------|----------|
| `CONFLICT_ERROR` | `0` | Throw on first conflicting file |
| `CONFLICT_SKIP` | `1` | Silently skip, record `reason = 'conflict_skip'` |
| `CONFLICT_OVERWRITE` | `2` | Always overwrite (default, historical behavior) |
| `CONFLICT_NEWER` | `3` | Keep whichever file (archive or existing) is newer |
| `CONFLICT_OLDER` | `4` | Keep whichever file is older |

A callable can also be provided: `setConflictMode(callable)`. It receives `(array $entry, string $extractedPath, ?string &$reason)` (`$entry` is the manifest entry) and returns `true` to overwrite or `false` to skip; on false it may set `$reason`, else `REASON_CONFLICT_CALLABLE_SKIP` is recorded. A `\TypeError` thrown inside it skips the entry with `REASON_CONFLICT_CALLABLE_ERROR_SKIP`. A directory entry is never a conflict. `CONFLICT_ERROR` throws through `_error()`. The built-in resolvers are the protected `resolveConflict*()` methods; `getConflictModeFunction()` selects one, and an unrecognized value overwrites.

## Entry Type Constants (@since 4.3.3)

| Constant | Value | Description |
|----------|-------|-------------|
| `TYPE_FILE` | `0` | Regular file (typeflag `'0'` or empty) |
| `TYPE_HARDLINK` | `1` | Hard link |
| `TYPE_SYMLINK` | `2` | Symbolic link |
| `TYPE_CHAR_SPECIAL` | `3` | Character device |
| `TYPE_BLOCK_SPECIAL` | `4` | Block device |
| `TYPE_DIRECTORY` | `5` | Directory |
| `TYPE_FIFO` | `6` | FIFO special file |
| `TYPE_CONTIGUOUS` | `7` | Contiguous file |
| `TYPE_GNU_LONG_NAME` | `76` | GNU long-filename extension (internal) |
| `TYPE_GNU_LONG_LINK` | `75` | GNU long-linkpath extension (internal) |

## Other Constants (@since 4.3.3)

- Compression (`getCompression()`): `COMPRESSION_NONE` 0, `COMPRESSION_GZIP` 1, `COMPRESSION_BZIP2` 2, `COMPRESSION_LZMA` 3.
- `MAX_LONG_NAME_LENGTH` 65536: the longest GNU long name or long link target read; a larger one throws before its data is read.
- `WORKING_DIR_MODE` 0o755 (directories while extracting, before final modes), `DEFAULT_DIR_MODE` 0o755 (unused inside PRADO, which uses `Prado::getDefaultDirPermissions()`), `DEFAULT_CONFLICT_MODE` (`CONFLICT_OVERWRITE`), `DEFAULT_EXCEPTION_CLASS` (`'\Exception'`).

## Skip Reason Constants (@since 4.3.3)

| Constant | Value | When set |
|----------|-------|----------|
| `REASON_ZIP_SLIP` | `'zip_slip'` | Path traversal attempt |
| `REASON_DEVICE` | `'device'` | Device / FIFO special file |
| `REASON_SYMLINK` | `'symlink'` | Symlink target outside destination |
| `REASON_HARDLINK` | `'hardlink'` | Hard link target outside destination |
| `REASON_CONFLICT_SKIP` | `'conflict_skip'` | `CONFLICT_SKIP` mode |
| `REASON_CONFLICT_EXISTING_NEWER` | `'conflict_existing_newer'` | `CONFLICT_NEWER` — existing file is newer |
| `REASON_CONFLICT_EXISTING_OLDER` | `'conflict_existing_older'` | `CONFLICT_OLDER` — existing file is older |
| `REASON_CONFLICT_CALLABLE_SKIP` | `'conflict_callable_skip'` | Callable returned false |
| `REASON_CONFLICT_CALLABLE_ERROR_SKIP` | `'conflict_callable_error_skip'` | Callable threw `TypeError` |

## Security Constants (@since 4.3.3)

| Constant | Value | Description |
|----------|-------|-------------|
| `SECURITY_ZIP_SLIP_ATTACK` | `'zip_slip_attack'` | Manifest `security` field for path traversal |
| `SECURITY_IS_DEVICE` | `'is_device'` | Manifest `security` field for device files |
| `SECURITY_LINKPATH_OUTSIDE_DESTINATION` | `'linkpath_above_root'` | Manifest `security` field for links outside root |

## Atomic Extraction (@since 4.3.3)

When `Atomic=true`:
1. **Phase 1 — Staging**: All entries extracted to a temp staging directory adjacent to the destination. Destination untouched. If phase 1 fails, staging dir is removed; destination unchanged.
2. **Phase 2 — Merge**: Files moved from staging to destination one by one. Overwritten originals are backed up. If merge fails, moved files are removed, originals restored from backup, staging and backup dirs removed.

The staging directory is also removed when the archive cannot be opened. `_staging_directory()` and `_onStagingReady()` are subclass hooks.

## Restore on Failure (non-atomic)

In default (non-atomic) mode, files overwritten during extraction are backed up to a private directory. On success the backup directory is removed, including the backup of a directory that a file entry replaced; on failure the newly-written files are removed and originals restored. An entry the archive repeats keeps its first backup, so the original is what returns.

## Manifest Inspection (@since 4.3.3)

`getManifest()` scans without extracting (lazily, once) and returns `array<string, array>` keyed by the normalized relative POSIX path; directory keys end in `/` and come immediately before their children. After `extract()`, `getExtractManifest()` returns the same entries plus `extracted` and `extractedPath`, and `getSkippedFiles()` filters it to entries with a `reason`.

```php
$extractor = new TTarFileExtractor('/path/to/archive.tar.gz');
foreach ($extractor->getManifest() as $path => $entry) {
    // $entry['reason'] / ['security'] are set on an entry that would be skipped
}
$extractor->extract($dest);
$skipped = $extractor->getSkippedFiles();
```

Entry keys: `path`, `type` (`file`, `directory`, `symlink`, `hardlink`, `char_device`, `block_device`, `fifo`), `typeflag` (`TYPE_*`), `tarpath`/`tarpath_norm` (raw and traversal-free POSIX path), `tarlink`/`tarlink_norm`, `filepath`/`filepath_norm` (OS-native), `filename`, `linkpath`/`linkpath_norm`, `linkname`, `size`, `mtime`, `mode`, `uid`, `gid`, `uname`, `gname`, `checksum`, `filesafe`, `linksafe` (`''` for non-links), `device`; plus `reason` and `security` on a skipped entry, and `extracted`/`extractedPath` in the extraction manifest only. An entry or link target above the root (`/../evil`) keeps its raw form and is reported unsafe.

Per-entry accessors take the relative archive path and return null for an unknown path: `getManifestInfo()`, `getManifestValue($path, $key)`, `getManifestType()`, `getManifestTypeFlag()`, `getManifestTarPath()`/`...Normalized()`, `getManifestTarLink()`/`...Normalized()`, `getManifestFilePath()`/`...Normalized()`, `getManifestLinkPath()`/`...Normalized()`, `getManifestSize()`, `Mtime()`, `Mode()`, `Uid()`, `Gid()`, `Uname()`, `Gname()`, `getManifestIsSafe()`, `getManifestUnsafeReason()`, `getManifestSecurity()`, `getManifestIsFile()` (a file or contiguous entry), `IsDirectory()`, `IsSymLink()`, `IsDevice()`, `getManifestIsTypeFlag($path, $typeFlag)`, and `getExtractManifestInfo()`. `getManifestPaths()` lists the keys.

## Key Methods

| Method | Description |
|--------|-------------|
| `__construct(string $tarpath)` | Accepts local path or URL |
| `extract(string $path = ''): bool` | Extract all entries to `$path` |
| `getManifest(): array` / `getExtractManifest(): ?array` | Scan manifest / extraction manifest (null before `extract()`) |
| `hasSkippedFiles(): bool` / `getSkippedFiles(): array` | Entries skipped by the last extraction |
| `get/setAtomic`, `get/setConflictMode`, `get/setStrict`, `get/setDirModeOverride(?int)`, `get/setFileModeOverride(?int)`, `get/setUrlTimeout(float)`, `get/setRetainTempFile`, `get/setExceptionClass(?string)` | Properties above |
| `getTarPath(): string` | Archive path or URL |
| `getTempPath(): ?string` / `clearTempFile(): ?bool` | The active temp tar (download or decompression); delete it (null when none, false when `unlink()` failed) |
| `getCompression(): int` | Detected `COMPRESSION_*` constant |

## Subclass Hooks
`extractModify()`, `_extractList()`, `processLongHeader(array &$header): bool` (return true to stop reading; reads GNU long name and long link headers in either order), `_error()`, `_staging_directory()`, `_onStagingReady()`, `_backup_dir_name()`, `_resolvePhysicalPath()`, `_normalizePath()`, and `static isSystemWindows()`, which the extractor calls through `static` so a subclass override selects the platform.

## Gotchas

- **LZMA requires CLI** — no PHP extension exists; `xzdec` or `xz` must be in `$PATH`.
- **CLI fallback for gz/bz2** — if the PHP extension is absent, the corresponding CLI tool is tried. If neither is available, extraction fails.
- **Strict mode default is `true`** — path traversal (Zip Slip) throws by default. Set `Strict=false` only if you control the archive source.
- **Link checks resolve the disk** — the lexical check (`_validatePathSecurity()`, `_validateLinkTarget()`) is followed by `_isPhysicallyInside()`, which resolves every symlink on disk with `_resolvePhysicalPath()` (dangling links included, 40 links at most) and compares with the physical destination. The entry's directory (a directory entry itself), each symlink target, and each hard link target must resolve inside. A chain such as `lnk -> .`, `lnk/up -> ..` passes the lexical check link by link and fails this one. Symlinks are resolved again after the last entry, since a later entry can turn an earlier target outside (`a -> b/..`, then `b -> .`). A symlink already in the destination is followed only when it resolves inside. `_mergeStaging()` repeats the checks against the destination.
- **Link targets** — a symlink target is relative to the link's directory; a hard link names another archive member and is resolved from the archive root, as tar defines it. A dangling symlink at an entry's path counts as existing for conflict and atomic handling.
- **Manifest `reason`/`security` keys** — present only on skipped entries. `security` is set only for security violations (not conflict skips), making it easy to distinguish the two categories.
- **Truncated or corrupt archives** — truncated file data throws an incorrect-size error, a non-octal checksum an invalid-checksum error, and a GNU long name with no following entry (or an empty one) an error; none is a `TPhpErrorException`.
- **Destination `0`** — a destination directory named `0` extracts normally.
- **Temp files** — remote archives, and the tar a CLI decompression writes (LZMA always; gzip or bzip2 without their PHP extension), are written to `sys_get_temp_dir()` as the temp file (`getTempPath()`), deleted at the close of each operation. Set `RetainTempFile=true` when you need to call `getManifest()` and then `extract()` on the same archive without downloading or decompressing twice; the retained file is reused and deleted by the destructor.

## Change Log
- 4.3.3 — Resolves symbolic links on disk when checking an entry, a link target, or a hard link target, so a chain of links inside the destination cannot write or link outside it (#1699, #1737).
- 4.3.3 — Refuses a GNU long name or link over `MAX_LONG_NAME_LENGTH` before reading it (#1699).
- 4.3.3 — Resolves a hard link name from the archive root; it was resolved against the link's directory (#1699).
- 4.3.3 — Reports a command-line decompression that exits with an error or writes nothing; a failed `xz` run's truncated output was extracted (#1510).
- 4.3.3 — Deletes the tar a CLI decompression writes (also for a local archive) at the close, and a CLI-decompressed tar it cannot open; both were left in the temp directory (#1537, #1707).
- 4.3.3 — Calls `isSystemWindows()` through `static`; a subclass override was ignored (#1707).
- 4.3.3 — Applies a GNU long name and a long link in either order; refuses a long name with no entry after it or an empty one (#1707, #1720).
- 4.3.3 — Downloads a remote archive past a read of the single byte `0` (#1707).
- 4.3.3 — Removes the atomic staging directory when the archive cannot be opened (#1707).
- 4.3.3 — Reports an entry or link target above the root as unsafe instead of throwing `TypeError` (#1707).
- 4.3.3 — Reports truncated file data as an incorrect size and a non-octal checksum as an invalid checksum instead of throwing `TPhpErrorException` (#1707).
- 4.3.3 — Extracts into a directory named `0` (#1707).
- 4.3.3 — Treats a dangling symlink at an entry's path as existing (#1707).
- 4.3.3 — A failed extraction restores the original of an entry the archive repeats, not its first archive version (#1707).
- 4.3.3 — Removes the backup of a directory that a file entry replaces (#1707).
- 4.3.3 — Extracts into a destination that climbs above the root, such as `/../tmp`; every entry was refused as Zip Slip (#1722).
