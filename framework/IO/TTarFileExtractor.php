<?php

/**
 * TTarFileExtractor class file
 *
 * @author Vincent Blavet <vincent@phpconcept.net>
 */

namespace Prado\IO;

if (!defined('PRADO_TAR_DIR_DEFAULT')) {
	define('PRADO_TAR_DIR_DEFAULT', true);
}

/**
 * TTarFileExtractor class
 *
 * Extracts files from TAR archives.
 *
 * Supported formats:
 *  - Uncompressed tar     (.tar)
 *  - Gzip-compressed tar  (.tar.gz, .tgz)   — requires the zlib extension
 *  - Bzip2-compressed tar (.tar.bz2, .tbz2) — requires the bz2 extension
 *  - LZMA-compressed tar  (.tar.xz, .txz)   — requires the `xz` or `xzdec` system command
 *
 * The format is detected from magic bytes. File extension is used as a fallback when
 * bytes are unavailable, for example when passed a remote URL before the file is
 * downloaded. LZMA (.tar.xz, .txz) is extracted by command line function into an
 * uncompressed temporary tar file.  If the PHP gz/bzip2 extensions are not
 * available, the class will attempt to use the command line executables, in the
 * same way that LZMA is required to. LZMA does not have a php extension (yet).
 *
 * Remote archives (http://, https://, and ftp://) are downloaded to a system temp file,
 * extracted, and the temp file is deleted automatically on completion.
 *
 * **Extraction with restore on failure**
 *
 * Files are written directly to the destination.  If a file will be overwritten it
 * is renamed to a private backup directory created adjacent to the destination.
 * On success the backups are discarded; on failure any newly-written files are
 * removed and the originals are restored from backup, leaving the destination in
 * the pre-extraction state.
 *
 * **Atomic extraction**
 *
 * When {@see setAtomic()} is set to `true` (default `false`) extraction uses a
 * two-phase strategy to keep the destination directory consistent at all times.
 *
 * *Phase 1 — staging:* All archive entries are extracted to a private staging
 * directory created adjacent to the destination.  The destination is never
 * touched during this phase.  If phase 1 fails the staging directory is removed
 * and the destination remains exactly as it was before extraction began.
 *
 * *Phase 2 — merge ({@see _mergeStaging()}):* Files are moved from the staging
 * directory to the destination one by one.  Any file that would be overwritten
 * is first renamed into a private backup directory (also adjacent to the
 * destination) using the same backup structure as non-atomic extraction.  If the
 * merge fails part-way through, all already-moved files are removed, every
 * overwritten original is restored from the backup directory, and both the
 * backup and staging directories are removed — leaving the destination in its
 * original state.  On success the backup and staging directories are removed.
 *
 * Use {@see getAtomic()} / {@see setAtomic()} to toggle the mode.
 *
 * **Permission overrides**
 *
 * {@see setDirModeOverride()} replaces the UNIX mode applied to every extracted
 * directory, overriding whatever the archive stored.  When null (the default)
 * the archive's own mode is used; {@see getDirModeOverride()} provides a
 * {@see \Prado\Prado::getDefaultDirPermissions()} fallback for intermediate parent
 * directories that have no archive entry.  {@see setFileModeOverride()} does the
 * same for regular files.  The setuid, setgid, and sticky bits an archive stores are
 * dropped unless {@see setPreservePermissions()} is true.
 *
 * **Conflict modes**
 *
 * When a destination file already exists the behaviour is controlled by
 * {@see getConflictMode()} / {@see setConflictMode()}.  Choose from the five
 * `CONFLICT_*` constants:
 *  - `CONFLICT_OVERWRITE` (default) — always replace the existing file.
 *  - `CONFLICT_ERROR`    — abort with an exception on the first conflict.
 *  - `CONFLICT_SKIP`     — silently skip entries that conflict.
 *  - `CONFLICT_NEWER`    — keep whichever copy (archive or existing) is newer.
 *  - `CONFLICT_OLDER`    — keep whichever copy (archive or existing) is older.
 * Or provide your own callback function.
 *
 * Directory entries are never considered a conflict.
 *
 * **Security**
 *
 * In strict mode (the default) extraction is aborted if any entry would escape the
 * destination directory (Zip Slip Attack), or point a symlink or hard link outside it.
 * Both checks resolve the symbolic links already on disk, those an earlier entry
 * created included, so a chain of links that are each inside the destination cannot
 * lead outside it.  Each symlink is checked again after the last entry, and a regular
 * file replaces a symlink at its path instead of writing through it.
 * With strict mode disabled those entries are skipped and recorded via
 * {@see getSkippedFiles()}.  A manifest scan ({@see getManifest()}) always annotates
 * entries that would be skipped with a `reason` key, regardless of strict mode.
 * Security violations additionally carry a `security` key (e.g. `'zip_slip_attack'`,
 * `'is_device'`, `'linkpath_above_root'`), which is absent on conflict-based skips,
 * making it easy to distinguish the two categories.
 *
 * **Basic usage**
 * ```php
 * $extractor = new TTarFileExtractor('/path/to/archive.tar.gz');
 * $extractor->extract('/destination/directory');
 * ```
 *
 * @author Vincent Blavet <vincent@phpconcept.net>
 * @author Brad Anderson <belisoful@icloud.com> v4.3.3 - Zip Slip Defense, Manifest
 *			Inspection, Restore on Failure, Atomic extraction, gz/bzip2/xz decompression,
 *			honors tar file and directory modes, callable conflict mode.file conflict
 *			resolution.
 * @since 3.0
 */
class TTarFileExtractor
{
	// =========================================================================
	// TAR typeflag constants (POSIX.1-1988 §3.1.1 + GNU extensions).
	// Digit-based typeflags ('0'–'7') map directly to their integer value.
	// Letter-based typeflags are stored as their ASCII/ord value so that every
	// 		constant is an unambiguous integer.
	// =========================================================================

	/**
	 * @var int Tar Type Constant - Regular file (typeflag '0'; also covers the empty-string old-format entry)
	 * @since 4.3.3
	 */
	public const TYPE_FILE = 0;

	/**
	 * @var int Tar Type Constant - Hard link (typeflag '1')
	 * @since 4.3.3
	 */
	public const TYPE_HARDLINK = 1;

	/**
	 * @var int Tar Type Constant - Symbolic link (typeflag '2')
	 * @since 4.3.3
	 */
	public const TYPE_SYMLINK = 2;

	/**
	 * @var int Tar Type Constant - Character special device (typeflag '3')
	 * @since 4.3.3
	 */
	public const TYPE_CHAR_SPECIAL = 3;

	/**
	 * @var int Tar Type Constant - Block special device (typeflag '4')
	 * @since 4.3.3
	 */
	public const TYPE_BLOCK_SPECIAL = 4;

	/**
	 * @var int Tar Type Constant - Directory (typeflag '5')
	 * @since 4.3.3
	 */
	public const TYPE_DIRECTORY = 5;

	/**
	 * @var int Tar Type Constant - FIFO special file (typeflag '6')
	 * @since 4.3.3
	 */
	public const TYPE_FIFO = 6;

	/**
	 * @var int Tar Type Constant - Contiguous file (typeflag '7')
	 * @since 4.3.3
	 */
	public const TYPE_CONTIGUOUS = 7;

	/**
	 * @var int GNU long-filepath extension (typeflag 'L', ASCII 76).
	 * Used internally by {@see processLongHeader()} — not a real file entry.
	 * @since 4.3.3
	 */
	public const TYPE_GNU_LONG_NAME = 76;   // ord('L')

	/**
	 * @var int GNU long-linkpath extension (typeflag 'K', ASCII 75).
	 * @since 4.3.3
	 */
	public const TYPE_GNU_LONG_LINK = 75;   // ord('K')

	// =========================================================================
	// Conflict-mode constants
	// =========================================================================

	/**
	 * Abort extraction (throw) when an entry would overwrite an existing file.
	 * Directory entries are never considered a conflict.
	 * @since 4.3.3
	 */
	public const CONFLICT_ERROR = 0;

	/**
	 * Silently skip any entry whose destination file already exists.
	 * The skipped entry is recorded in the extraction manifest with
	 * `reason = 'conflict_skip'`.
	 * @since 4.3.3
	 */
	public const CONFLICT_SKIP = 1;

	/**
	 * Always overwrite existing destination files with archive entries.
	 * This is the default conflict mode and matches historical behaviour.
	 * @since 4.3.3
	 */
	public const CONFLICT_OVERWRITE = 2;

	/**
	 * When a destination file already exists, keep whichever copy — archive
	 * entry or existing file — has the **newer** modification time.  If the
	 * existing file is newer the archive entry is skipped and recorded with
	 * `reason = 'conflict_existing_newer'`.
	 * @since 4.3.3
	 */
	public const CONFLICT_NEWER = 3;

	/**
	 * When a destination file already exists, keep whichever copy — archive
	 * entry or existing file — has the **older** modification time.  If the
	 * existing file is older the archive entry is skipped and recorded with
	 * `reason = 'conflict_existing_older'`.
	 * @since 4.3.3
	 */
	public const CONFLICT_OLDER = 4;

	// =========================================================================
	// Reason constants
	// =========================================================================

	/**
	 * Skip reason: a tar entry whose stored path contains `../` sequences that would
	 * write files outside the extraction root (Zip Slip attack).
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_ZIP_SLIP = 'zip_slip';

	/**
	 * Skip reason: the tar entry is a character special, block special, or FIFO
	 * device file.  Device files cannot be safely extracted.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_DEVICE = 'device';

	/**
	 * Skip reason: the tar entry is a symbolic link whose target resolves outside
	 * the extraction root.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_SYMLINK = 'symlink';

	/**
	 * Skip reason: the tar entry is a hard link whose target resolves outside the
	 * extraction root.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_HARDLINK = 'hardlink';

	/**
	 * Skip reason: the destination file already exists and the active conflict mode
	 * is {@see CONFLICT_SKIP}.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_CONFLICT_SKIP = 'conflict_skip';

	/**
	 * Skip reason: the destination file already exists, the active conflict mode is
	 * {@see CONFLICT_NEWER}, and the existing file is newer than (or the same age
	 * as) the archive entry — so the existing file is kept.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_CONFLICT_EXISTING_NEWER = 'conflict_existing_newer';

	/**
	 * Skip reason: the destination file already exists, the active conflict mode is
	 * {@see CONFLICT_OLDER}, and the existing file is older than (or the same age
	 * as) the archive entry — so the existing file is kept.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_CONFLICT_EXISTING_OLDER = 'conflict_existing_older';

	/**
	 * Skip reason: the active conflict mode is a user-supplied callable that returned
	 * a falsy value without setting `$reason`.  The extractor uses this constant as
	 * the default skip reason in that case.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_CONFLICT_CALLABLE_SKIP = 'conflict_callable_skip';

	/**
	 * Skip reason: the active conflict mode is a user-supplied callable that threw a
	 * `\TypeError` (e.g. the callable has an incompatible signature).  The entry is
	 * skipped and this constant is recorded as the reason.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const REASON_CONFLICT_CALLABLE_ERROR_SKIP = 'conflict_callable_error_skip';

	// =========================================================================
	// Security constants
	// =========================================================================

	/**
	 * Security-violation type recorded in the manifest `security` field when an
	 * entry is skipped because its stored path would escape the extraction root
	 * (Zip Slip attack).
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const SECURITY_ZIP_SLIP_ATTACK = 'zip_slip_attack';

	/**
	 * Security-violation type recorded in the manifest `security` field when an
	 * entry is skipped because it is a device or FIFO special file.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const SECURITY_IS_DEVICE = 'is_device';

	/**
	 * Security-violation type recorded in the manifest `security` field when an
	 * entry is skipped because its symlink or hard-link target path resolves above
	 * the extraction root.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const SECURITY_LINKPATH_OUTSIDE_DESTINATION = 'linkpath_above_root';


	// =========================================================================
	// Compression constants
	// =========================================================================

	/**
	 * @var int Uncompressed tar archive
	 * @since 4.3.3
	 */
	public const COMPRESSION_NONE = 0;

	/**
	 * @var int Gzip-compressed tar (.tar.gz, .tgz)
	 * @since 4.3.3
	 */
	public const COMPRESSION_GZIP = 1;

	/**
	 * @var int Bzip2-compressed tar (.tar.bz2, .tbz2)
	 * @since 4.3.3
	 */
	public const COMPRESSION_BZIP2 = 2;

	/**
	 * @var int LZMA-compressed tar (.tar.xz, .txz)
	 * @since 4.3.3
	 */
	public const COMPRESSION_LZMA = 3;

	/**
	 * CLI decompression command candidates, keyed by COMPRESSION_* constant.
	 *
	 * Each entry is a list of `[command-name, flags-or-null]` pairs tried in
	 * priority order.  `flags` is a string inserted between the command name and
	 * the input path; `null` means no flags are added.  The command line built is:
	 *
	 *   `<cmd> [flags] <input> > <output>`
	 *
	 * Used by {@see _decompressViaCli()} for LZMA (always) and as a fallback for
	 * gzip / bzip2 when the corresponding PHP extension is unavailable.
	 *
	 * @var array<int, list<array{0: string, 1: null|string}>>
	 * @since 4.3.3
	 */
	private const CLI_DECOMPRESS_CANDIDATES = [
		1 => [['gunzip', '-c'],  ['gzip',  '-dc']],   // COMPRESSION_GZIP
		2 => [['bunzip2', '-c'], ['bzip2', '-dc']],   // COMPRESSION_BZIP2
		3 => [['xzdec',  null],  ['xz',   '-dc']],    // COMPRESSION_LZMA
	];

	// =========================================================================
	// Staging / working-mode constants
	// =========================================================================

	/**
	 * UNIX mode applied to directories during extraction before final permissions
	 * are set by the deferred-chmod pass.  Also used for the restore backup directory
	 * and any intermediate parent directories created by {@see _dirCheck()}.
	 * Owner+group can read, write, and traverse; world has no access.
	 *
	 * @var int
	 * @since 4.3.3
	 */
	public const WORKING_DIR_MODE = 0o755;

	/**
	 * UNIX mode applied to extracted directories when none is specified. Within PRADO,
	 * {@see \Prado\Prado::getDefaultDirPermissions()} will be used instead and this
	 * constant is unused.
	 *
	 * @var int
	 * @since 4.3.3
	 */
	public const DEFAULT_DIR_MODE = 0o755;

	/**
	 * The default conflict mode for when there is a conflict between existing files and
	 * files being extracted.
	 *
	 * @var int
	 * @since 4.3.3
	 */
	public const DEFAULT_CONFLICT_MODE = self::CONFLICT_OVERWRITE;

	/**
	 * The default thrown exception class.
	 *
	 * @var string
	 * @since 4.3.3
	 */
	public const DEFAULT_EXCEPTION_CLASS = '\Exception';

	/**
	 * The most symbolic links {@see _resolvePhysicalPath()} follows for one path, as
	 * Linux's `MAXSYMLINKS`; a longer chain is treated as a loop.
	 *
	 * @var int
	 * @since 4.4.0
	 */
	private const MAX_LINK_DEPTH = 40;

	/**
	 * The longest GNU long name or long link target, in bytes, the extractor reads.  A
	 * longer one throws before its data is read, since the data is held in memory.  It is
	 * many times any platform's `PATH_MAX`.
	 *
	 * @var int
	 * @since 4.4.0
	 */
	public const MAX_LONG_NAME_LENGTH = 65536;

	// =========================================================================
	// Properties
	// =========================================================================

	/**
	 * @var string Name / URL of the tar archive.
	 */
	private string $_tarpath = '';

	/**
	 * @var ?resource Active file handle (null when closed).
	 */
	private $_file;

	/**
	 * @var float Timeout in seconds for remote URL downloads. Default 6 s.
	 * @since 4.3.3
	 */
	private float $_urlTimeout = 6.0;

	/**
	 * When true the temp file created for a URL download or LZMA decompression
	 * is retained until the object is destroyed instead of being deleted after
	 * each extraction.  Useful when scanning before extracting the same archive.
	 * @var bool
	 * @since 4.3.3
	 */
	private bool $_retainTempFile = false;

	/**
	 * @var ?string Absolute path to the local copy of a remote or LZMA archive.
	 */
	private ?string $_temp_tarpath = null;

	/**
	 * @var bool Abort (throw) on security issues when true; skip and record when false.
	 * @since 4.3.3
	 */
	private bool $_strict = true;

	/**
	 * @var bool Apply the setuid, setgid, and sticky bits an archive stores when true.
	 * @since 4.4.0
	 */
	private bool $_preservePermissions = false;

	/**
	 * @var int Compression type in use for the currently-open file handle.
	 * @since 4.3.3
	 */
	private int $_workingCompression = self::COMPRESSION_NONE;

	/**
	 * @var int Compression type detected for this archive (persists after extraction).
	 * @since 4.3.3
	 */
	private int $_compression = self::COMPRESSION_NONE;

	/**
	 * @var ?array<string,array> Clean manifest (no extraction fields).  Null until populated.
	 * @since 4.3.3
	 */
	private ?array $_tarManifest = null;

	/**
	 * @var ?array<string,array> Full extraction manifest including extracted/extractedPath/reason.
	 * @since 4.3.3
	 */
	private ?array $_tarExtractManifest = null;

	/**
	 * When true, extraction uses a private staging directory so that the destination
	 * is left untouched on failure.  When false (the default), files are written
	 * directly to the destination; {@see $_restoreOnFailure} controls whether a
	 * lightweight backup-and-restore safety net is applied in that case.
	 * @var bool
	 * @since 4.3.3
	 */
	private bool $_atomic = false;

	/**
	 * Controls how existing destination files are handled during extraction.
	 * One of the CONFLICT_* constants.  This may be a callable as well.
	 * Default CONFLICT_OVERWRITE.
	 * @var mixed
	 * @since 4.3.3
	 */
	private mixed $_conflictMode = null;

	/**
	 * When non-null, overrides the UNIX permission bits applied to every
	 * directory created or updated during extraction, regardless of the
	 * mode stored in the archive entry.
	 * When null, the archive's stored mode is used; {@see getDirModeOverride()}
	 * falls back to {@see \Prado\Prado::getDefaultDirPermissions()} when the
	 * Prado class is available (used for intermediate parent directories
	 * that have no archive entry of their own).
	 * @var ?int
	 * @since 4.3.3
	 */
	private ?int $_dirModeOverride = null;

	/**
	 * When non-null, overrides the UNIX permission bits applied to every
	 * file written during extraction, regardless of the mode stored in the
	 * archive entry.  When null, the archive's stored mode is used.
	 * @var ?int
	 * @since 4.3.3
	 */
	private ?int $_fileModeOverride = null;

	/**
	 * Fully-qualified class name of the exception thrown by {@see _error()}.
	 * When null, {@see DEFAULT_EXCEPTION_CLASS} (`\Exception`) is used.
	 * The class must be constructable with a single string message argument.
	 *
	 * @var ?string
	 * @since 4.3.3
	 */
	private ?string $_exceptionClass = null;

	// =========================================================================
	// Construction / Destruction
	// =========================================================================

	/**
	 * @param string $p_tarpath Path or URL of the tar archive to operate on.
	 */
	public function __construct(string $p_tarpath)
	{
		$this->setTarPath($p_tarpath);
	}

	/**
	 * Closes any open file handle and cleans up temporary files.
	 */
	public function __destruct()
	{
		$this->_completeTarFile();
	}

	// =========================================================================
	// Public API — Extraction
	// =========================================================================

	/**
	 * Extracts the archive to the specified directory.
	 *
	 * @param string $p_destPath Destination directory.  Defaults to the current
	 *                            working directory when empty.
	 * @return bool True on success, false on error.
	 */
	public function extract(string $p_destPath = ''): bool
	{
		return $this->extractModify($p_destPath !== '' ? $p_destPath : (string) getcwd());
	}

	// =========================================================================
	// Public API — Extraction Settings
	// =========================================================================

	/**
	 * Returns the path or URL of the tar archive this extractor operates on.
	 *
	 * @return string Local file path or remote URL (http/https/ftp).
	 * @since 4.3.3
	 */
	public function getTarPath(): string
	{
		return $this->_tarpath;
	}

	/**
	 * Internally sets the tarpath of the extractor.
	 *
	 * @param string $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	protected function setTarPath(string $value): static
	{
		$this->_tarpath = $value;
		return $this;
	}

	/**
	 * Returns whether strict mode is enabled.
	 *
	 * @return bool
	 * @since 4.3.3
	 */
	public function getStrict(): bool
	{
		return $this->_strict;
	}

	/**
	 * Enables or disables strict mode.
	 * In strict mode (default) any security violation aborts extraction with an
	 * exception.  When disabled, violations are skipped and recorded instead.
	 *
	 * @param bool $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setStrict(bool $value): static
	{
		$this->_strict = $value;
		return $this;
	}

	/**
	 * Returns whether atomic extraction is enabled (default false).
	 *
	 * @return bool
	 * @since 4.3.3
	 */
	public function getAtomic(): bool
	{
		return $this->_atomic;
	}

	/**
	 * Enables or disables atomic extraction.
	 *
	 * When false (the default) files are written directly to the destination;
	 * pre-existing files are backed up before overwriting and restored on failure.
	 *
	 * When true, files are staged in a private temp directory first; the
	 * destination is modified only during the final merge phase, which backs up
	 * any overwritten files so they can be restored on failure.  Atomic mode
	 * provides a stronger all-or-nothing guarantee at the cost of extra I/O and
	 * temporary disk space.
	 *
	 * @param bool $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setAtomic(bool $value): static
	{
		$this->_atomic = $value;
		return $this;
	}

	/**
	 * Returns the active conflict mode (one of the `CONFLICT_*` constants).
	 *
	 * @return mixed
	 * @since 4.3.3
	 */
	public function getConflictMode(): mixed
	{
		return $this->_conflictMode ?? self::DEFAULT_CONFLICT_MODE;
	}

	/**
	 * Sets how extraction handles a destination file that already exists.
	 *
	 * Accepts either one of the five `CONFLICT_*` integer constants or any PHP
	 * callable with the signature:
	 *   `function(array $entry, string $extractedPath, ?string &$reason): bool`
	 * A callable must return `true` to overwrite the existing file or `false` to
	 * skip the entry.  When returning `false` it may set `$reason` to a custom
	 * string; if left empty the extractor records {@see REASON_CONFLICT_CALLABLE_SKIP}.
	 * A `\TypeError` thrown inside the callable causes the entry to be skipped with
	 * {@see REASON_CONFLICT_CALLABLE_ERROR_SKIP}.
	 *
	 * @param mixed $value One of `CONFLICT_ERROR`, `CONFLICT_SKIP`,
	 *                     `CONFLICT_OVERWRITE`, `CONFLICT_NEWER`, `CONFLICT_OLDER`,
	 *                     or a PHP callable.
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setConflictMode(mixed $value): static
	{
		$this->_conflictMode = $value;
		return $this;
	}

	/**
	 * Returns the directory-permission override, or a fallback when none is set.
	 *
	 * Resolution order:
	 *  1. The value set via {@see setDirModeOverride()} if non-null.
	 *  2. {@see \Prado\Prado::getDefaultDirPermissions()} when the Prado class is
	 *     available (using the fully-qualified name so this method remains portable
	 *     independent of any `use` import).
	 *  3. `null` — callers that need a concrete mode should use `?? 0o755`.
	 *
	 * This method serves as the single authority for intermediate parent directories
	 * (those with no explicit archive entry), replacing direct calls to
	 * `Prado::getDefaultDirPermissions()` throughout the extractor.
	 *
	 * @return ?int UNIX permission bits, or null when no default is available.
	 * @since 4.3.3
	 */
	public function getDirModeOverride(): ?int
	{
		if ($this->_dirModeOverride !== null) {
			return $this->_dirModeOverride;
		}
		if (defined('PRADO_TAR_DIR_DEFAULT') && constant('PRADO_TAR_DIR_DEFAULT') && class_exists('\Prado\Prado')) {
			return \Prado\Prado::getDefaultDirPermissions();
		}
		// Only PRADO_TAR_DIR_DEFAULT defined false before this file loads, or use outside Prado, reaches this.
		return null; // @codeCoverageIgnore
	}

	/**
	 * Sets a directory-permission override applied to every directory created or
	 * updated during extraction.  Pass `null` to restore default behaviour (use the
	 * archive's stored mode, falling back to {@see \Prado\Prado::getDefaultDirPermissions()}).
	 *
	 * @param ?int $value UNIX permission bits (e.g. `0o755`), or null to clear.
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setDirModeOverride(?int $value): static
	{
		$this->_dirModeOverride = $value;
		return $this;
	}

	/**
	 * Returns the file-permission override, or null when none is set (meaning the
	 * archive's stored mode is used).
	 *
	 * @return ?int UNIX permission bits, or null.
	 * @since 4.3.3
	 */
	public function getFileModeOverride(): ?int
	{
		return $this->_fileModeOverride;
	}

	/**
	 * Sets a file-permission override applied to every regular file written during
	 * extraction.  Pass `null` to restore default behaviour (use the archive's
	 * stored mode).
	 *
	 * @param ?int $value UNIX permission bits (e.g. `0o644`), or null to clear.
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setFileModeOverride(?int $value): static
	{
		$this->_fileModeOverride = $value;
		return $this;
	}

	/**
	 * Returns whether the setuid, setgid, and sticky bits stored in the archive are
	 * applied.  When false (the default) archive modes are masked to `0o777`, as GNU tar
	 * does for a user other than root.  {@see setFileModeOverride()} and
	 * {@see setDirModeOverride()} are applied as given either way.
	 *
	 * @return bool
	 * @since 4.4.0
	 */
	public function getPreservePermissions(): bool
	{
		return $this->_preservePermissions;
	}

	/**
	 * Sets whether the setuid, setgid, and sticky bits stored in the archive are applied.
	 *
	 * @param bool $value
	 * @return static $this For method chaining.
	 * @since 4.4.0
	 */
	public function setPreservePermissions(bool $value): static
	{
		$this->_preservePermissions = $value;
		return $this;
	}

	/**
	 * Returns the mode an entry stores, masked to `0o777` unless {@see getPreservePermissions()}.
	 *
	 * @param array $entry Header or manifest entry with a `mode` key.
	 * @return int UNIX permission bits; 0 when none are stored.
	 * @since 4.4.0
	 */
	protected function _archiveMode(array $entry): int
	{
		$mode = (int) ($entry['mode'] ?? 0);
		return $this->getPreservePermissions() ? $mode : ($mode & 0o777);
	}

	/**
	 * Returns the fully-qualified exception class name used by {@see _error()}.
	 *
	 * @return string
	 * @since 4.3.3
	 */
	public function getExceptionClass(): string
	{
		return $this->_exceptionClass ?? self::DEFAULT_EXCEPTION_CLASS;
	}

	/**
	 * Sets the exception class thrown by {@see _error()}.  The class must exist
	 * and be constructable with a single string message argument (i.e. extend
	 * `\Exception` or implement `\Throwable` with a compatible constructor).
	 * Invalid values are stored as-is; {@see _error()} validates at throw time
	 * and falls back to `\Exception` when the stored value is unusable.
	 *
	 * @param ?string $value Fully-qualified class name, e.g. `\RuntimeException`.
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setExceptionClass(?string $value): static
	{
		if (empty($value)) {
			$this->_exceptionClass = null;
		} else {
			$this->_exceptionClass = $value;
		}
		return $this;
	}

	// =========================================================================
	// Protected — Conflict Resolution
	// =========================================================================

	/**
	 * Returns a callable that implements the active conflict-resolution strategy.
	 *
	 * The returned callable has the signature:
	 *   `function(array $entry, string $extractedPath, ?string &$reason): bool`
	 * where returning `true` means "overwrite / write the entry" and `false` means
	 * "skip the entry" (with `$reason` set to the appropriate `REASON_CONFLICT_*`
	 * constant).
	 *
	 * For the five built-in {@see CONFLICT_*} constants the method returns one of
	 * the `resolveConflict*()` methods on this instance.  When {@see getConflictMode()}
	 * returns a PHP callable instead of a constant, that callable is wrapped so that:
	 *  - A truthy return → overwrite (reason stays null).
	 *  - A falsy return with an empty `$reason` → skip with
	 *    `REASON_CONFLICT_CALLABLE_SKIP`.
	 *  - A `\TypeError` thrown inside the callable → skip with
	 *    `REASON_CONFLICT_CALLABLE_ERROR_SKIP`.
	 * An unrecognised non-callable value falls back to
	 * {@see resolveConflictOverwriteExisting()} (always overwrite).
	 *
	 * @param mixed $conflictMode a CONFLICT_* constant or callable; null uses {@see getConflictMode()}
	 * @return callable(array,string,?string&):bool
	 * @since 4.3.3
	 */
	protected function getConflictModeFunction(mixed $conflictMode = null): callable
	{
		$conflictMode ??= $this->getConflictMode();
		return match (true) {
			$conflictMode === self::CONFLICT_ERROR => [$this, 'resolveConflictError'],
			$conflictMode === self::CONFLICT_SKIP => [$this, 'resolveConflictSkipTar'],
			$conflictMode === self::CONFLICT_OVERWRITE => [$this, 'resolveConflictOverwriteExisting'],
			$conflictMode === self::CONFLICT_NEWER => [$this, 'resolveConflictNewer'],
			$conflictMode === self::CONFLICT_OLDER => [$this, 'resolveConflictOlder'],
			is_callable($conflictMode) => function (array $entry, string $extractedPath, ?string &$reason) use ($conflictMode): bool {
				try {
					$result = (bool) $conflictMode($entry, $extractedPath, $reason);
					if (!$result && empty($reason)) {
						$reason = self::REASON_CONFLICT_CALLABLE_SKIP;
					}
				} catch (\TypeError $e) {
					$result = false;
					$reason = self::REASON_CONFLICT_CALLABLE_ERROR_SKIP;
				}
				return $result;
			},
			default => [$this, 'resolveConflictOverwriteExisting'],
		};
	}

	/**
	 * Conflict resolver for {@see CONFLICT_ERROR}: aborts extraction with an exception.
	 * Never returns normally; always throws via {@see _error()}.
	 *
	 * @param array   $entry         Archive entry metadata.
	 * @param string  $extractedPath Absolute destination path that already exists.
	 * @param ?string &$reason       Not used; the method throws before setting it.
	 * @return bool Never returns.
	 * @since 4.3.3
	 */
	protected function resolveConflictError(array $entry, string $extractedPath, ?string &$reason): bool
	{
		$this->_error("Conflict: '$extractedPath' already exists");
	}

	/**
	 * Conflict resolver for {@see CONFLICT_SKIP}: always skips the archive entry.
	 * Sets `$reason` to {@see REASON_CONFLICT_SKIP} and returns false.
	 *
	 * @param array   $entry         Archive entry metadata.
	 * @param string  $extractedPath Absolute destination path.
	 * @param ?string &$reason       Receives {@see REASON_CONFLICT_SKIP}.
	 * @return bool Always false (skip extraction).
	 * @since 4.3.3
	 */
	protected function resolveConflictSkipTar(array $entry, string $extractedPath, ?string &$reason): bool
	{
		$reason = self::REASON_CONFLICT_SKIP;
		return false;
	}

	/**
	 * Conflict resolver for {@see CONFLICT_OVERWRITE}: always overwrites.
	 *
	 * @param array   $entry         Archive entry metadata.
	 * @param string  $extractedPath Absolute destination path.
	 * @param ?string &$reason       Not modified.
	 * @return bool Always true (overwrite with extraction).
	 * @since 4.3.3
	 */
	protected function resolveConflictOverwriteExisting(array $entry, string $extractedPath, ?string &$reason): bool
	{
		return true;
	}

	/**
	 * Conflict resolver for {@see CONFLICT_NEWER}: keeps the newer copy.
	 *
	 * If the archive entry is strictly newer than the existing file, it overwrites.
	 * Otherwise the existing file is kept and `$reason` is set to
	 * {@see REASON_CONFLICT_EXISTING_NEWER}.
	 *
	 * @param array   $entry         Archive entry metadata (must contain 'mtime').
	 * @param string  $extractedPath Absolute destination path.
	 * @param ?string &$reason       Receives {@see REASON_CONFLICT_EXISTING_NEWER} when skipping.
	 * @return bool True to overwrite with extraction, false to skip the extraction.
	 * @since 4.3.3
	 */
	protected function resolveConflictNewer(array $entry, string $extractedPath, ?string &$reason): bool
	{
		// The newer copy "wins" and is kept.  If the archive entry is strictly newer,
		// overwrite the existing file; otherwise leave the existing file in place.
		$existingMtime = (int) @filemtime($extractedPath);
		$archiveMtime = (int) ($entry['mtime'] ?? 0);
		$overwrite = $archiveMtime > $existingMtime;
		if (!$overwrite) {
			$reason = self::REASON_CONFLICT_EXISTING_NEWER;
		}
		return $overwrite;
	}

	/**
	 * Conflict resolver for {@see CONFLICT_OLDER}: keeps the older copy.
	 *
	 * If the archive entry is strictly older than the existing file, it overwrites.
	 * Otherwise the existing file is kept and `$reason` is set to
	 * {@see REASON_CONFLICT_EXISTING_OLDER}.
	 *
	 * @param array   $entry         Archive entry metadata (must contain 'mtime').
	 * @param string  $extractedPath Absolute destination path.
	 * @param ?string &$reason       Receives {@see REASON_CONFLICT_EXISTING_OLDER} when skipping.
	 * @return bool True to overwrite with extraction, false to skip the extraction.
	 * @since 4.3.3
	 */
	protected function resolveConflictOlder(array $entry, string $extractedPath, ?string &$reason): bool
	{
		// The older copy "wins" and is kept.  If the archive entry is strictly older,
		// overwrite the existing file; otherwise leave the existing file in place.
		$existingMtime = (int) @filemtime($extractedPath);
		$archiveMtime = (int) ($entry['mtime'] ?? 0);
		$overwrite = $archiveMtime < $existingMtime;
		if (!$overwrite) {
			$reason = self::REASON_CONFLICT_EXISTING_OLDER;
		}
		return $overwrite;
	}

	// =========================================================================
	// Public API — Skipped / Security
	// =========================================================================

	/**
	 * Returns whether any entries were skipped during the last extraction.
	 *
	 * @return bool
	 * @since 4.3.3
	 */
	public function hasSkippedFiles(): bool
	{
		return count($this->getSkippedFiles()) > 0;
	}

	/**
	 * Returns the extraction-manifest entries that were skipped.
	 * Each entry contains at minimum `reason`, `filepath`, and `typeflag` keys.
	 *
	 * @return array Filtered subset of {@see getExtractManifest()}.
	 * @since 4.3.3
	 */
	public function getSkippedFiles(): array
	{
		return array_filter($this->getExtractManifest() ?? [], static function (array $entry): bool {
			return isset($entry['reason']);
		});
	}

	// =========================================================================
	// Public API — URL / Temp File Settings
	// =========================================================================

	/**
	 * Returns the HTTP/HTTPS timeout in seconds used when downloading remote archives.
	 *
	 * @return float Default 6.0 seconds.
	 * @since 4.3.3
	 */
	public function getUrlTimeout(): float
	{
		return $this->_urlTimeout;
	}

	/**
	 * Sets the HTTP/HTTPS timeout in seconds for downloading remote archives.
	 *
	 * @param float $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setUrlTimeout(float $value): static
	{
		$this->_urlTimeout = $value;
		return $this;
	}

	/**
	 * Returns whether the temp file for a URL or LZMA archive is retained
	 * across multiple operations until the object is destroyed.
	 *
	 * @return bool Default false.
	 * @since 4.3.3
	 */
	public function getRetainTempFile(): bool
	{
		return $this->_retainTempFile;
	}

	/**
	 * Sets whether the temp file for a URL or LZMA archive is retained across
	 * multiple operations (useful for scan-then-extract workflows).
	 *
	 * @param bool $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	public function setRetainTempFile(bool $value): static
	{
		$this->_retainTempFile = $value;
		return $this;
	}

	/**
	 * Returns the path of the currently-active temporary tar file, or null if none.
	 *
	 * @return ?string
	 * @since 4.3.3
	 */
	public function getTempPath(): ?string
	{
		return $this->_temp_tarpath;
	}

	/**
	 * Sets the path of the currently-active temporary tar file.
	 * Pass `null` to clear it (no temp file in use).
	 *
	 * @param ?string $value Absolute path to the temp file, or null to clear.
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	protected function setTempPath(?string $value): static
	{
		$this->_temp_tarpath = $value;
		return $this;
	}

	/**
	 * Deletes the current temporary tar file and clears the internal path.
	 *
	 * A temp file exists when the archive was downloaded from a remote URL or
	 * decompressed from LZMA (.tar.xz).  It can be retained across a
	 * scan-then-extract workflow via {@see setRetainTempFile()}, but any temp file
	 * is always removed by the destructor regardless.
	 *
	 * Return convention (matches historical `unlink()` semantics):
	 *  - `true`  — file was deleted successfully.
	 *  - `false` — `unlink()` failed; the file may still exist.
	 *  - `null`  — no temp file was present; nothing to delete.
	 *
	 * @return ?bool True on success, false if unlink failed, null if no file existed.
	 * @since 4.3.3
	 */
	public function clearTempFile(): ?bool
	{
		$temp_tarpath = $this->getTempPath();
		if ($temp_tarpath !== null) {
			if (!@unlink($temp_tarpath)) {
				return false;
			}
			$this->setTempPath(null);
			return true;
		}
		return null;
	}

	/**
	 * Returns the detected file compression type for this archive.
	 *
	 * @return int One of the COMPRESSION_* constants.
	 * @since 4.3.3
	 */
	public function getCompression(): int
	{
		return $this->_compression;
	}

	/**
	 * Internally sets the value of the detected file compression type if there is one.
	 *
	 * @param int $value
	 * @return static $this For method chaining.
	 * @since 4.3.3
	 */
	protected function setCompression(int $value): static
	{
		$this->_compression = $value;
		return $this;
	}

	// =========================================================================
	// Public API — Manifest
	// =========================================================================


	/**
	 * Returns the full extraction manifest including `extracted`, `extractedPath`,
	 * `reason`, and `security` fields.  Populated after {@see extract()}; null before.
	 * Returns the full metadata map for every entry in the archive.
	 *
	 * Keys are normalized relative POSIX paths (always forward-slash separated);
	 * directory keys always end with `'/'` and appear immediately before their
	 * own children in the ordering (see {@see _sortManifest()}).
	 *
	 * Each value array contains at minimum:
	 *  - `path`           string   Canonical map key (matches the array key);
	 *                              derived from `tarpath_norm`.
	 *  - `type`           string   'file', 'directory', 'symlink', 'hardlink',
	 *                              'char_device', 'block_device', or 'fifo'.
	 *  - `typeflag`       int      One of the TYPE_* constants.
	 *  - `tarpath`        string   Raw POSIX path as stored in the tar header
	 *                              (forward-slash separated, may have a leading `/`).
	 *  - `tarpath_norm`   string   Normalized POSIX relative path (no leading `/`,
	 *                              no `..` sequences); used as the manifest key.
	 *  - `tarlink`        string   Raw POSIX link target as stored in the tar header
	 *                              (empty for non-link types).
	 *  - `tarlink_norm`   string   Normalized POSIX relative link target (no leading
	 *                              `/`, no `..` sequences).  Empty for non-link types.
	 *  - `filepath`       string   OS-native working path after prefix removal,
	 *                              using {@see DIRECTORY_SEPARATOR}.
	 *  - `filepath_norm`  string   Normalized OS-native relative path (no leading
	 *                              separator, no `..` sequences), using
	 *                              {@see DIRECTORY_SEPARATOR}.
	 *  - `filename`       string   Entry basename — `basename($filepath_norm)`.
	 *  - `linkpath`       string   OS-native symlink / hard-link target using
	 *                              {@see DIRECTORY_SEPARATOR} (empty for other types).
	 *  - `linkpath_norm`  string   Normalized OS-native link target path, using
	 *                              {@see DIRECTORY_SEPARATOR}.  Empty for non-link types.
	 *  - `linkname`       string   Link-target basename — `basename($linkpath_norm)`.
	 *                              Empty for non-link types.
	 *  - `size`           int      Stored size in bytes.
	 *  - `mtime`          int      Modification time (Unix epoch).
	 *  - `mode`           int      UNIX permission bits.
	 *  - `uid`            int      Numeric user ID.
	 *  - `gid`            int      Numeric group ID.
	 *  - `uname`          string   Symbolic user name.
	 *  - `gname`          string   Symbolic group name.
	 *  - `checksum`       int      Stored header checksum.
	 *  - `filesafe`       bool     True when `tarpath_norm` contains no traversal
	 *                              sequences (i.e. would not escape the destination).
	 *  - `linksafe`       mixed    `true` when `tarlink_norm` is safe; `false` when it
	 *                              contains traversal sequences.  Empty string (`''`)
	 *                              for non-link types (falsy, but not a bool).
	 *  - `device`         bool     True for character / block special device entries.
	 *  - `extracted`      bool     Was the entry extracted.
	 *  - `extractedPath`  string   Absolute path of the extracted file, directory,
	 *                              or link.
	 *  - `reason`         string   Present only when the entry would be skipped during
	 *                              extraction (e.g. 'zip_slip', 'device', 'symlink',
	 *                              'hardlink', 'conflict_skip',
	 *                              'conflict_existing_newer',
	 *                              'conflict_existing_older').
	 *  - `security`       string   Present only for entries skipped due to a security
	 *                              policy violation: 'zip_slip_attack', 'is_device',
	 *                              or 'linkpath_above_root'.  Absent for
	 *                              conflict-based skips, allowing callers to
	 *                              distinguish the two categories.
	 *
	 *
	 * @return ?array<string,array>
	 * @since 4.3.3
	 */
	public function getExtractManifest(): ?array
	{
		return $this->_tarExtractManifest;
	}

	/**
	 * Internally sets the extracted manifest after an extraction.
	 * When building just the Manifest, there is no extraction manifest.
	 *
	 * @since 4.3.3
	 * @param ?array<string,array> $value
	 * @return static
	 */
	protected function setExtractManifest(?array $value): static
	{
		$this->_tarExtractManifest = $value;
		return $this;
	}

	/**
	 * Returns the extraction manifest entry for the given path, including
	 * `extracted`, `extractedPath`, `reason`, and `security` fields.
	 *
	 * @param string $path Relative archive path.
	 * @return ?array
	 * @since 4.3.3
	 */
	public function getExtractManifestInfo(string $path): ?array
	{
		$key = $this->_findExtractManifestKey($path);
		return $key !== null ? $this->_tarExtractManifest[$key] : null;
	}

	/**
	 * Returns an ordered list of relative entry paths contained in the archive.
	 * Entries are sorted alphabetically; each directory key (which always ends
	 * with `'/'`) appears immediately before its own children.
	 * Triggers a lazy scan when the archive has not yet been extracted.
	 *
	 * @return string[]
	 * @since 4.3.3
	 */
	public function getManifestPaths(): array
	{
		return array_keys($this->getManifest());
	}

	/**
	 * Returns whether the manifest has been populated (by extraction or scan).
	 *
	 * @return bool
	 * @since 4.3.3
	 */
	protected function hasManifest(): bool
	{
		return $this->_tarManifest !== null;
	}

	/**
	 * Returns the full metadata map for every entry in the archive.
	 *
	 * Keys are normalized relative POSIX paths (always forward-slash separated);
	 * directory keys always end with `'/'` and appear immediately before their
	 * own children in the ordering (see {@see _sortManifest()}).
	 *
	 * Each value array contains at minimum:
	 *  - `path`           string   Canonical map key (matches the array key);
	 *                              derived from `tarpath_norm`.
	 *  - `type`           string   'file', 'directory', 'symlink', 'hardlink',
	 *                              'char_device', 'block_device', or 'fifo'.
	 *  - `typeflag`       int      One of the TYPE_* constants.
	 *  - `tarpath`        string   Raw POSIX path as stored in the tar header
	 *                              (forward-slash separated, may have a leading `/`).
	 *  - `tarpath_norm`   string   Normalized POSIX relative path (no leading `/`,
	 *                              no `..` sequences); used as the manifest key.
	 *  - `tarlink`        string   Raw POSIX link target as stored in the tar header
	 *                              (empty for non-link types).
	 *  - `tarlink_norm`   string   Normalized POSIX relative link target (no leading
	 *                              `/`, no `..` sequences).  Empty for non-link types.
	 *  - `filepath`       string   OS-native working path after prefix removal,
	 *                              using {@see DIRECTORY_SEPARATOR}.
	 *  - `filepath_norm`  string   Normalized OS-native relative path (no leading
	 *                              separator, no `..` sequences), using
	 *                              {@see DIRECTORY_SEPARATOR}.
	 *  - `filename`       string   Entry basename — `basename($filepath_norm)`.
	 *  - `linkpath`       string   OS-native symlink / hard-link target using
	 *                              {@see DIRECTORY_SEPARATOR} (empty for other types).
	 *  - `linkpath_norm`  string   Normalized OS-native link target path, using
	 *                              {@see DIRECTORY_SEPARATOR}.  Empty for non-link types.
	 *  - `linkname`       string   Link-target basename — `basename($linkpath_norm)`.
	 *                              Empty for non-link types.
	 *  - `size`           int      Stored size in bytes.
	 *  - `mtime`          int      Modification time (Unix epoch).
	 *  - `mode`           int      UNIX permission bits.
	 *  - `uid`            int      Numeric user ID.
	 *  - `gid`            int      Numeric group ID.
	 *  - `uname`          string   Symbolic user name.
	 *  - `gname`          string   Symbolic group name.
	 *  - `checksum`       int      Stored header checksum.
	 *  - `filesafe`       bool     True when `tarpath_norm` contains no traversal
	 *                              sequences (i.e. would not escape the destination).
	 *  - `linksafe`       mixed    `true` when `tarlink_norm` is safe; `false` when it
	 *                              contains traversal sequences.  Empty string (`''`)
	 *                              for non-link types (falsy, but not a bool).
	 *  - `device`         bool     True for character / block special device entries.
	 *  - `reason`         string   Present only when the entry would be skipped during
	 *                              extraction (e.g. 'zip_slip', 'device', 'symlink',
	 *                              'hardlink', 'conflict_skip',
	 *                              'conflict_existing_newer',
	 *                              'conflict_existing_older').
	 *  - `security`       string   Present only for entries skipped due to a security
	 *                              policy violation: 'zip_slip_attack', 'is_device',
	 *                              or 'linkpath_above_root'.  Absent for
	 *                              conflict-based skips, allowing callers to
	 *                              distinguish the two categories.
	 *
	 * If the archive has not been extracted yet, a scan-only pass is performed.
	 *
	 * @return array<string,array>
	 * @since 4.3.3
	 */
	public function getManifest(): array
	{
		if (!$this->hasManifest()) {
			$this->_openRead();
			// Retain the temp file (URL download / LZMA) so a following
			// extract() can reuse it without re-downloading.
			if ($this->getTempPath() !== null) {
				$this->setRetainTempFile(true);
			}

			$extractionManifest = [];
			try {
				$this->_extractList(null, $extractionManifest, null, null);
			} finally {
				$this->_close();
			}

			$this->_sortManifest($extractionManifest);
			$this->setManifest($extractionManifest);
		}

		return $this->_tarManifest ?? [];
	}

	/**
	 * Populates the manifest from an extraction or scan manifest, stripping
	 * extraction-specific fields (`extracted`, `extractedPath`).
	 *
	 * @param mixed $manifest
	 * @since 4.3.3
	 */
	protected function setManifest($manifest): void
	{
		$this->_tarManifest = [];
		if (!is_array($manifest)) {
			return;
		}
		foreach ($manifest as $path => $entry) {
			$clean = $entry;
			// Strip extraction-only fields; keep 'reason' so callers can inspect
			// which entries would be skipped (zip_slip, device, symlink, hardlink).
			unset($clean['extracted'], $clean['extractedPath']);
			$this->_tarManifest[$path] = $clean;
		}
	}

	/**
	 * Returns the clean manifest entry for the given path, or null if not found.
	 * The returned array does not include `extracted` or `extractedPath`.
	 * `reason` (and `security`) are preserved when present.
	 *
	 * @param string $path Relative archive path.
	 * @return ?array
	 * @since 4.3.3
	 */
	public function getManifestInfo(string $path): ?array
	{
		$key = $this->_findManifestKey($path);
		return $key !== null ? $this->_tarManifest[$key] : null;
	}

	/**
	 * Returns a single field from the clean manifest entry for the given path.
	 *
	 * @param string $path Relative archive path.
	 * @param string $key  Field name.
	 * @return mixed Field value, or null if the path or field is not found.
	 * @since 4.3.3
	 */
	public function getManifestValue(string $path, string $key): mixed
	{
		$found = $this->_findManifestKey($path);
		return $found !== null ? ($this->_tarManifest[$found][$key] ?? null) : null;
	}

	/**
	 * Returns the entry type string ('file', 'directory', 'symlink', etc.)
	 * for the given archive path, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string 'file', 'directory', 'symlink', 'hardlink', 'char_device',
	 *                 'block_device', 'fifo', or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestType(string $path): ?string
	{
		return $this->getManifestValue($path, 'type');
	}

	/**
	 * Returns the TYPE_* constant value for the given archive path, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int One of the `TYPE_*` constants, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestTypeFlag(string $path): ?int
	{
		return $this->getManifestValue($path, 'typeflag');
	}

	/**
	 * Returns the raw POSIX path (`tarpath`) for the given archive entry, exactly as
	 * stored in the tar header.
	 *
	 * The value uses forward slashes and preserves the trailing `/` that tar archives
	 * append to directory entries.  No normalisation is applied; for the
	 * traversal-safe variant see {@see getManifestTarPathNormalized()}.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Raw POSIX path as stored in the tar header, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestTarPath(string $path): ?string
	{
		return $this->getManifestValue($path, 'tarpath');
	}

	/**
	 * Returns the normalized POSIX path (`tarpath_norm`) for the given archive entry.
	 *
	 * Traversal sequences are resolved and leading `/` is stripped.  The trailing `/`
	 * that tar appends to directory entries is preserved so that directory entries
	 * remain distinguishable from files.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Normalized POSIX path (trailing separator preserved for directories),
	 *                 or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestTarPathNormalized(string $path): ?string
	{
		return $this->getManifestValue($path, 'tarpath_norm');
	}

	/**
	 * Returns the raw POSIX link target (`tarlink`) for the given archive entry, exactly
	 * as stored in the tar header.
	 *
	 * Returns an empty string for non-link entries (regular files, directories).
	 * Returns null if the path is not found in the manifest.
	 * For the normalized variant see {@see getManifestTarLinkNormalized()}.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Raw POSIX link target (empty for non-link entries), or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestTarLink(string $path): ?string
	{
		return $this->getManifestValue($path, 'tarlink');
	}

	/**
	 * Returns the normalized POSIX link target (`tarlink_norm`) for the given archive entry.
	 *
	 * Traversal sequences are resolved and leading `/` is stripped.
	 * Returns an empty string for non-link entries (regular files, directories).
	 * Returns null if the path is not found in the manifest.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Normalized POSIX link target (empty for non-link entries),
	 *                 or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestTarLinkNormalized(string $path): ?string
	{
		return $this->getManifestValue($path, 'tarlink_norm');
	}

	/**
	 * Returns the OS-native path (`filepath`) for the given archive entry.
	 *
	 * Derived from `tarpath` by replacing `/` with {@see DIRECTORY_SEPARATOR}
	 * after prefix removal.  The trailing separator that tar appends to directory
	 * entries is preserved as {@see DIRECTORY_SEPARATOR}.  For the traversal-safe
	 * variant see {@see getManifestFilePathNormalized()}.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string OS-native path (trailing separator preserved for directories),
	 *                 or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestFilePath(string $path): ?string
	{
		return $this->getManifestValue($path, 'filepath');
	}

	/**
	 * Returns the normalized OS-native path (`filepath_norm`) for the given archive entry.
	 *
	 * Derived from `tarpath_norm` by replacing `/` with {@see DIRECTORY_SEPARATOR}
	 * and stripping the trailing separator.  Directory entries therefore appear
	 * without a trailing separator here, unlike `tarpath_norm` which preserves the
	 * trailing `'/'`.  Traversal sequences are resolved.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Normalized OS-native path (no trailing separator), or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestFilePathNormalized(string $path): ?string
	{
		return $this->getManifestValue($path, 'filepath_norm');
	}

	/**
	 * Returns the OS-native link target (`linkpath`) for the given archive entry.
	 *
	 * Derived from `tarlink` by replacing `/` with {@see DIRECTORY_SEPARATOR}.
	 * Returns an empty string for non-link entries (regular files, directories).
	 * Returns null if the path is not found in the manifest.
	 * For the normalized variant see {@see getManifestLinkPathNormalized()}.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string OS-native link target (empty for non-link entries), or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestLinkPath(string $path): ?string
	{
		return $this->getManifestValue($path, 'linkpath');
	}

	/**
	 * Returns the normalized OS-native link target (`linkpath_norm`) for the given archive entry.
	 *
	 * Derived from `tarlink_norm` by replacing `/` with {@see DIRECTORY_SEPARATOR}.
	 * Trailing slashes and traversal sequences are resolved.
	 * Returns an empty string for non-link entries (regular files, directories).
	 * Returns null if the path is not found in the manifest.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Normalized OS-native link target (empty for non-link entries),
	 *                 or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestLinkPathNormalized(string $path): ?string
	{
		return $this->getManifestValue($path, 'linkpath_norm');
	}

	/**
	 * Returns the stored size in bytes for the given archive entry, or null if not found.
	 * TAR archives do not store a creation time; use {@see getManifestMtime()}.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int Size in bytes, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestSize(string $path): ?int
	{
		return $this->getManifestValue($path, 'size');
	}

	/**
	 * Returns the modification timestamp (Unix epoch) for the given archive entry,
	 * or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int Unix timestamp, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestMtime(string $path): ?int
	{
		return $this->getManifestValue($path, 'mtime');
	}

	/**
	 * Returns the UNIX permission bits (mode) for the given archive entry,
	 * or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int UNIX permission bits (e.g. 0644), or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestMode(string $path): ?int
	{
		return $this->getManifestValue($path, 'mode');
	}

	/**
	 * Returns the numeric user ID for the given archive entry, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int Numeric UID, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestUid(string $path): ?int
	{
		return $this->getManifestValue($path, 'uid');
	}

	/**
	 * Returns the numeric group ID for the given archive entry, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?int Numeric GID, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestGid(string $path): ?int
	{
		return $this->getManifestValue($path, 'gid');
	}

	/**
	 * Returns the symbolic user name for the given archive entry, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Symbolic user name, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestUname(string $path): ?string
	{
		return $this->getManifestValue($path, 'uname');
	}

	/**
	 * Returns the symbolic group name for the given archive entry, or null if not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string Symbolic group name, or null if not found.
	 * @since 4.3.3
	 */
	public function getManifestGname(string $path): ?string
	{
		return $this->getManifestValue($path, 'gname');
	}

	/**
	 * Returns whether the given archive path is free of traversal sequences.
	 * True = safe, false = contains '..', absolute, or Windows drive-letter prefix.
	 * Returns null if the path is not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?bool True if safe, false if unsafe, null if not found.
	 * @since 4.3.3
	 */
	public function getManifestIsSafe(string $path): ?bool
	{
		return $this->getManifestValue($path, 'filesafe');
	}

	/**
	 * Returns the skip-reason string stored for the given archive path, or null if none.
	 * A non-null value means the entry would be (or was) skipped during extraction.
	 * The value is one of the `REASON_*` constants.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string One of the `REASON_*` constants, or null if the entry is safe.
	 * @since 4.3.3
	 */
	public function getManifestUnsafeReason(string $path): ?string
	{
		return $this->getManifestValue($path, 'reason');
	}

	/**
	 * Returns the security-violation type for the given archive path, or null if the
	 * entry is safe (or not found).  A non-null return means the entry was (or would
	 * be) skipped specifically due to a security policy, not merely a conflict.
	 *
	 * Possible return values: 'zip_slip_attack', 'is_device', 'linkpath_above_root'.
	 * Returns null for safe entries and for conflict-based skips.
	 *
	 * @param string $path Relative archive path.
	 * @return ?string
	 * @since 4.3.3
	 */
	public function getManifestSecurity(string $path): ?string
	{
		return $this->getManifestValue($path, 'security');
	}

	/**
	 * Returns whether the given archive entry is a regular file.
	 * Returns null if the path is not found.
	 *
	 * True when the entry's typeflag is {@see TYPE_FILE} (`0`) or
	 * {@see TYPE_CONTIGUOUS} (`7`), both of which represent regular file content.
	 *
	 * @param string $path Relative archive path.
	 * @return ?bool True if the entry is a regular file, false otherwise, null if not found.
	 * @since 4.3.3
	 */
	public function getManifestIsFile(string $path): ?bool
	{
		$typeflag = $this->getManifestValue($path, 'typeflag');
		if ($typeflag === null) {
			return null;
		}
		return $typeflag === self::TYPE_FILE || $typeflag === self::TYPE_CONTIGUOUS;
	}

	/**
	 * Returns whether the given archive entry is a directory.
	 * Returns null if the path is not found.
	 *
	 * True when the entry's typeflag is {@see TYPE_DIRECTORY} (`5`).
	 *
	 * @param string $path Relative archive path.
	 * @return ?bool True if the entry is a directory, false otherwise, null if not found.
	 * @since 4.3.3
	 */
	public function getManifestIsDirectory(string $path): ?bool
	{
		$typeflag = $this->getManifestValue($path, 'typeflag');
		if ($typeflag === null) {
			return null;
		}
		return $typeflag === self::TYPE_DIRECTORY;
	}

	/**
	 * Returns whether the given archive entry is a symbolic link.
	 * Returns null if the path is not found.
	 *
	 * True when the entry's typeflag is {@see TYPE_SYMLINK} (`2`).
	 *
	 * @param string $path Relative archive path.
	 * @return ?bool True if the entry is a symlink, false otherwise, null if not found.
	 * @since 4.3.3
	 */
	public function getManifestIsSymLink(string $path): ?bool
	{
		$typeflag = $this->getManifestValue($path, 'typeflag');
		if ($typeflag === null) {
			return null;
		}
		return $typeflag === self::TYPE_SYMLINK;
	}

	/**
	 * Returns whether the given archive entry is a device or FIFO special file.
	 * Returns null if the path is not found.
	 *
	 * @param string $path Relative archive path.
	 * @return ?bool True if the entry is a character/block device or FIFO, null if not found.
	 * @since 4.3.3
	 */
	public function getManifestIsDevice(string $path): ?bool
	{
		return $this->getManifestValue($path, 'device');
	}

	/**
	 * Returns whether the given archive entry's typeflag matches the given `TYPE_*` constant.
	 * Returns null if the path is not found.
	 *
	 * ```php
	 * $extractor->getManifestIsTypeFlag('link.txt', TTarFileExtractor::TYPE_HARDLINK);
	 * $extractor->getManifestIsTypeFlag('dev',      TTarFileExtractor::TYPE_CHAR_SPECIAL);
	 * ```
	 *
	 * @param string $path     Relative archive path.
	 * @param int    $typeFlag One of the `TYPE_*` constants.
	 * @return ?bool True if the entry's typeflag matches `$typeFlag`, false otherwise,
	 *               null if the path is not found.
	 * @since 4.3.3
	 */
	public function getManifestIsTypeFlag(string $path, int $typeFlag): ?bool
	{
		$value = $this->getManifestValue($path, 'typeflag');
		if ($value === null) {
			return null;
		}
		return $value === $typeFlag;
	}

	// =========================================================================
	// Protected — Core Extraction
	// =========================================================================

	/**
	 * Extracts the archive to $p_destPath, optionally stripping a path prefix.
	 * On failure, any newly-written files are removed and pre-existing files that
	 * were overwritten are restored from backup, leaving the destination in its
	 * pre-extraction state.  A destination that climbs above the root, such as
	 * `/../tmp`, names the path below the root (`/tmp`), as the filesystem resolves it.
	 *
	 * @param string  $p_destPath      Destination directory.
	 * @param ?string $p_remove_path   Path prefix to strip from each entry's path.
	 * @return bool True on success.
	 */
	protected function extractModify(string $p_destPath, ?string $p_remove_path = null): bool
	{
		$p_destPath = $this->_normalizeDestination($p_destPath);
		if ($p_destPath !== '') {
			$p_checkPath = rtrim($p_destPath, '/\\');

			// Pre-check: fail fast if the destination is not writable.
			if (is_dir($p_checkPath)) {
				if (!is_writable($p_checkPath)) {
					$this->_error("Extraction destination '$p_checkPath' is not writable");
				}
			} else {
				$parentDir = dirname($p_checkPath);
				if (!is_dir($parentDir)) {
					$this->_error("Extraction destination parent '$parentDir' does not exist");
				}
				if (!is_writable($parentDir)) {
					$this->_error("Extraction destination parent '$parentDir' is not writable");
				}
			}
			if ($this->getAtomic()) {
				return $this->_extractAtomic($p_destPath, $p_remove_path);
			}
		}
		return $this->_extractDirect($p_destPath, $p_remove_path);
	}

	/**
	 * Core archive-reading loop.  Reads every entry from the open file handle,
	 * recording metadata and (when $p_destPath is non-null) writing files to disk.
	 *
	 * @param ?string    $p_destPath           Destination root; null triggers scan/list mode.
	 * @param array      &$p_manifest          Receives per-entry metadata.
	 * @param null|array $p_file_list          Allow list of paths; null = all entries.
	 * @param ?string    $p_remove_path_prefix Path prefix to strip from stored paths.
	 * @param mixed      $conflictMode         CONFLICT_* constant; null = uses {@see getConflictMode()}.
	 * @param bool       $applyPermissions     When false, skip chmod/touch on files and dirs.
	 * @param ?callable  $preWriteHook         Optional hook called just before writing each
	 *                                         non-directory entry (after conflict checks pass).
	 *                                         Signature: `function(string $extractedPath, bool $preexisted): void`.
	 *                                         Used by {@see _extractDirect()} to back up
	 *                                         pre-existing files before they are overwritten.
	 *                                         The hook may throw to abort the extraction.
	 * @return bool True on success.
	 */
	protected function _extractList(
		?string $p_destPath,
		array &$p_manifest,
		?array $p_file_list,
		?string $p_remove_path_prefix,
		mixed $conflictMode = null,
		bool $applyPermissions = true,
		?callable $preWriteHook = null
	): bool {
		$conflictMode ??= $this->getConflictMode();

		// ------------------------------------------------------------------
		// Closure: record one entry into the manifest.
		// $security is set to the violation type string ('zip_slip_attack', 'is_device',
		// 'linkpath_above_root') for entries skipped due to a security policy,
		// letting callers distinguish security violations from conflict skips.
		// ------------------------------------------------------------------
		$recordEntryDetail = function (array $fileInfo, ?string $extractedPath, ?string $reason = null, ?string $security = null) use (&$p_manifest): void {
			$mapKey = $fileInfo['tarpath_norm'];

			$fileInfo['path'] = $mapKey;

			if ($extractedPath !== null) {
				$fileInfo['extracted'] = true;
				$fileInfo['extractedPath'] = $extractedPath;
			}
			if ($reason !== null) {
				$fileInfo['reason'] = $reason;
			}
			if ($security !== null) {
				$fileInfo['security'] = $security;
			}

			$p_manifest[$mapKey] = $fileInfo;
		};

		// ------------------------------------------------------------------
		// Normalise destination path.
		// ------------------------------------------------------------------
		$directoryModes = [];

		if ($p_destPath !== null && $p_destPath !== '') {
			$p_destPath = $this->_translateWinPath($p_destPath, false);
			if ($p_destPath !== DIRECTORY_SEPARATOR && $p_destPath !== '.' . DIRECTORY_SEPARATOR) {
				$p_destPath = rtrim($p_destPath, '/\\');
			}
		}

		if ($p_remove_path_prefix) {
			$p_remove_path_prefix = $this->_translateWinPath($p_remove_path_prefix);
			if (!str_ends_with($p_remove_path_prefix, '/')) {
				$p_remove_path_prefix .= '/';
			}
			$p_remove_path_prefix_length = strlen($p_remove_path_prefix);
		} else {
			$p_remove_path_prefix_length = 0;
		}

		clearstatcache();

		// Physical destination: entry directories and link targets are checked against it
		// after the symbolic links already on disk are resolved.
		$v_realDest = ($p_destPath !== null && $p_destPath !== '') ? $this->_resolvePhysicalPath($p_destPath) : null;
		$v_symlinks = [];

		// ------------------------------------------------------------------
		// Main loop: read one 512-byte header at a time.
		// ------------------------------------------------------------------
		while (($v_binary_data = $this->_readBlock()) !== null
				&& $v_binary_data !== false
				&& strlen($v_binary_data) !== 0) {

			$v_header = [];
			$this->_readHeader($v_binary_data, $v_header);
			if (empty($v_header['filepath'])) {
				continue;
			}
			if ($this->processLongHeader($v_header)) {
				return false;
			}

			// Decide whether this entry should be extracted.
			$v_extract_file = $p_destPath !== null && $p_destPath !== '';

			if ($v_extract_file && is_array($p_file_list)) {
				$v_extract_file = false;
				foreach ($p_file_list as $allowedPath) {
					// $p_file_list entries are POSIX; compare against tarpath (raw POSIX).
					if (str_ends_with($allowedPath, '/')) {
						if (str_starts_with($v_header['tarpath'], $allowedPath)) {
							$v_extract_file = true;
							break;
						}
					} elseif ($allowedPath === $v_header['tarpath']) {
						$v_extract_file = true;
						break;
					}
				}
			}

			// Strip path prefix.
			// $p_remove_path_prefix is POSIX (processed via _translateWinPath); compare
			// against tarpath, then strip the same byte-length from filepath (safe because
			// each '/' maps 1:1 to DIRECTORY_SEPARATOR — both are single-byte characters).
			if ($p_remove_path_prefix && str_starts_with($v_header['tarpath'], $p_remove_path_prefix)) {
				$v_header['tarpath'] = substr($v_header['tarpath'], $p_remove_path_prefix_length);
				$v_header['tarpath_norm'] = substr($v_header['tarpath_norm'], $p_remove_path_prefix_length);
				$v_header['filepath'] = substr($v_header['filepath'], $p_remove_path_prefix_length);
				$v_header['filepath_norm'] = substr($v_header['filepath_norm'], $p_remove_path_prefix_length);
				$v_header['filesafe'] = $this->_isRelativePathSafe((string) $v_header['tarpath_norm']);
			}

			$typeFlag = $v_header['typeflag'];

			// ---------------------------------------------------------------
			// Scan / list mode — annotate entries that would be skipped.
			// ---------------------------------------------------------------
			if (!$v_extract_file) {
				// Path traversal.
				if (!($v_header['filesafe'] ?? true)) {
					$recordEntryDetail($v_header, null, self::REASON_ZIP_SLIP, self::SECURITY_ZIP_SLIP_ATTACK);
					if (($v_header['size'] ?? 0) > 0) {
						$this->_jumpBlock((int) ceil($v_header['size'] / 512));
					}
					continue;
				}
				// Device / special files.
				if (in_array($typeFlag, [self::TYPE_CHAR_SPECIAL, self::TYPE_BLOCK_SPECIAL, self::TYPE_FIFO], true)) {
					$recordEntryDetail($v_header, null, self::REASON_DEVICE, self::SECURITY_IS_DEVICE);
					if (($v_header['size'] ?? 0) > 0) {
						$this->_jumpBlock((int) ceil($v_header['size'] / 512));
					}
					continue;
				}
				// Unsafe symlink / hardlink targets.
				if ($typeFlag === self::TYPE_SYMLINK || $typeFlag === self::TYPE_HARDLINK) {
					$linkpath = trim($v_header['linkpath'] ?? '');
					$tarlink = trim($v_header['tarlink'] ?? $linkpath);
					$linksafe = $v_header['linksafe'] ?? $this->_isRelativePathSafe($this->_normalizePath($tarlink) ?? '');
					if (!$linksafe || str_starts_with($tarlink, '/')) {
						$reason = ($typeFlag === self::TYPE_SYMLINK) ? self::REASON_SYMLINK : self::REASON_HARDLINK;
						$recordEntryDetail($v_header, null, $reason, self::SECURITY_LINKPATH_OUTSIDE_DESTINATION);
						continue;
					}
				}
				// Normal scan: record metadata, skip data blocks.
				$recordEntryDetail($v_header, null);
				if (($v_header['size'] ?? 0) > 0
					&& !in_array($typeFlag, [self::TYPE_DIRECTORY, self::TYPE_SYMLINK, self::TYPE_HARDLINK], true)) {
					$this->_jumpBlock((int) ceil($v_header['size'] / 512));
				}
				continue;
			}	// end of List Mode - loop back to block processing.

			$extractedPath = $p_destPath . DIRECTORY_SEPARATOR . ltrim($v_header['filepath'], '/\\');

			// ---------------------------------------------------------------
			// Extraction mode — validate path security (Zip Slip).
			// ---------------------------------------------------------------
			if (!$this->_validatePathSecurity($extractedPath, $p_destPath)) {
				$message = "Zip Slip path traversal attempt detected: '$extractedPath'";
				if ($this->getStrict()) {
					$this->_error($message);
				}
				$recordEntryDetail($v_header, null, self::REASON_ZIP_SLIP, self::SECURITY_ZIP_SLIP_ATTACK);
				if (($v_header['size'] ?? 0) > 0) {
					$this->_jumpBlock((int) ceil($v_header['size'] / 512));
				}
				continue;
			}

			// A symbolic link on disk, from this archive or already present, can lead a
			// lexically safe path out of the destination.
			$v_container = ($typeFlag === self::TYPE_DIRECTORY) ? $extractedPath : dirname($extractedPath);
			if (!$this->_isPhysicallyInside($v_container, $v_realDest)) {
				$message = "Zip Slip path traversal attempt detected through a symbolic link: '$extractedPath'";
				if ($this->getStrict()) {
					$this->_error($message);
				}
				$recordEntryDetail($v_header, null, self::REASON_ZIP_SLIP, self::SECURITY_ZIP_SLIP_ATTACK);
				if (($v_header['size'] ?? 0) > 0 && !in_array($typeFlag, [self::TYPE_DIRECTORY, self::TYPE_SYMLINK, self::TYPE_HARDLINK], true)) {
					$this->_jumpBlock((int) ceil($v_header['size'] / 512));
				}
				continue;
			}

			// Device / special files.
			if (in_array($typeFlag, [self::TYPE_CHAR_SPECIAL, self::TYPE_BLOCK_SPECIAL, self::TYPE_FIFO], true)) {
				$message = "'Special' file type cannot be extracted: '$extractedPath'";
				if ($this->getStrict()) {
					$this->_error($message);
				}
				$recordEntryDetail($v_header, null, self::REASON_DEVICE, self::SECURITY_IS_DEVICE);
				if (($v_header['size'] ?? 0) > 0) {
					$this->_jumpBlock((int) ceil($v_header['size'] / 512));
				}
				continue;
			}

			// Snapshot pre-existence before _dirCheck creates the directory.  A dangling
			// symbolic link exists too; symlink() would follow it and write at its target.
			$v_preexisted = @file_exists($extractedPath) || @is_link($extractedPath);

			// ---------------------------------------------------------------
			// Conflict resolution (non-directory entries only).
			// Directories are always created or re-used — never a conflict.
			// ---------------------------------------------------------------
			$v_skip_conflict = false;
			$v_conflict_reason = null;

			if ($typeFlag !== self::TYPE_DIRECTORY && $v_preexisted && $conflictMode !== null) {
				$conflictModeFunction = $this->getConflictModeFunction($conflictMode);
				$v_skip_conflict = !$conflictModeFunction($v_header, $extractedPath, $v_conflict_reason);
			}

			if ($v_skip_conflict) {
				$recordEntryDetail($v_header, null, $v_conflict_reason);
				if (!in_array($typeFlag, [self::TYPE_DIRECTORY, self::TYPE_SYMLINK, self::TYPE_HARDLINK], true)
					&& ($v_header['size'] ?? 0) > 0) {
					$this->_jumpBlock((int) ceil($v_header['size'] / 512));
				}
				continue;
			}

			// ---------------------------------------------------------------
			// Ensure parent directory exists.
			// For TYPE_DIRECTORY entries we only create *parent* directories here;
			// the directory itself is created below with WORKING_DIR_MODE so that
			// files can be written into it before the deferred-chmod loop applies
			// the final (potentially restrictive) permission.
			//
			// Always pass WORKING_DIR_MODE as the working mode so that any intermediate
			// parent directories — whether they are archive entries whose final mode
			// will be applied by the deferred loop, or implicit parents with no archive
			// entry — remain owner+group traversable but are not world-accessible.
			// ---------------------------------------------------------------
			if (!$v_preexisted || $typeFlag === self::TYPE_DIRECTORY) {
				if (!$this->_dirCheck(dirname($extractedPath), self::WORKING_DIR_MODE)) {
					$this->_error("Unable to create path for '$extractedPath'");
				}
			}

			// Pre-write hook: invoked once per non-directory entry that will be written,
			// after all conflict checks pass.  Used by _extractDirect() to back up
			// pre-existing files before they are overwritten.  The hook may
			// throw to abort the extraction (caught by the caller).
			if ($preWriteHook !== null && $typeFlag !== self::TYPE_DIRECTORY) {
				$preWriteHook((string) $extractedPath, $v_preexisted);
			}

			// ---------------------------------------------------------------
			// Write — directory.
			// ---------------------------------------------------------------
			if ($typeFlag === self::TYPE_DIRECTORY) {
				$v_created = !$v_preexisted;
				if (!@file_exists($extractedPath)) {
					// Create with WORKING_DIR_MODE (owner+group only) so files can
					// be written into the directory before final permissions are applied.
					// The override (or tar mode) is applied by the deferred $directoryModes
					// loop below, which is only executed when $applyPermissions is true.
					if (!@mkdir($extractedPath, self::WORKING_DIR_MODE)) {
						$this->_error("Unable to create directory {$extractedPath}");
					}
					$v_created = true;
				}
				// Defer applying directory permissions until after extraction so the
				// directory remains writable while we write files into it.
				// getDirModeOverride() resolves in priority order: explicit override →
				// Prado::getDefaultDirPermissions() fallback → null (use tar-stored mode).
				$v_tarDirMode = $this->_archiveMode($v_header);

				$v_effDirMode = $this->getDirModeOverride() ?? $v_tarDirMode;
				if ($v_effDirMode > 0) {
					$directoryModes[$extractedPath] = $v_effDirMode;
				}
				$recordEntryDetail($v_header, $extractedPath);

				// ---------------------------------------------------------------
				// Write — symlink / hard link.
				// ---------------------------------------------------------------
			} elseif ($typeFlag === self::TYPE_SYMLINK || $typeFlag === self::TYPE_HARDLINK) {
				$isSymLink = ($typeFlag === self::TYPE_SYMLINK);
				$linkType = $isSymLink ? 'Symlink' : 'Hard link';
				$linkMethod = $isSymLink ? 'symlink' : 'link';

				// $p_remove_path_prefix is POSIX; compare against tarlink (raw POSIX),
				// then strip the same byte-length from linkpath (safe 1:1 mapping).
				if ($p_remove_path_prefix && str_starts_with($v_header['tarlink'], $p_remove_path_prefix)) {
					$v_header['tarlink'] = substr($v_header['tarlink'], $p_remove_path_prefix_length);
					$v_header['tarlink_norm'] = substr($v_header['tarlink_norm'], $p_remove_path_prefix_length);
					$v_header['linkpath'] = substr($v_header['linkpath'], $p_remove_path_prefix_length);
					$v_header['linkpath_norm'] = substr($v_header['linkpath_norm'], $p_remove_path_prefix_length);
					$v_header['linksafe'] = $this->_isRelativePathSafe($v_header['tarlink_norm']);
				}

				// A symlink target is relative to the link's directory; a hard link names
				// another archive member, relative to the archive root.
				$v_linkpath = trim($v_header['linkpath'] ?? '');
				$v_linkBase = $isSymLink ? dirname($extractedPath) : $p_destPath;
				$v_linkTarget = $this->_isAbsolutePath($v_linkpath) ? $v_linkpath : $v_linkBase . DIRECTORY_SEPARATOR . $v_linkpath;
				if (!$this->_validateLinkTarget($v_linkpath, $v_linkBase, $p_destPath)
					|| !$this->_isPhysicallyInside($v_linkTarget, $v_realDest)) {
					$message = "$linkType target outside extraction directory: $v_linkpath";
					if ($this->getStrict()) {
						$this->_error($message);
					}
					$v_linkViolation = $isSymLink ? self::REASON_SYMLINK : self::REASON_HARDLINK;
					$recordEntryDetail($v_header, null, $v_linkViolation, self::SECURITY_LINKPATH_OUTSIDE_DESTINATION);
					continue;
				}

				// Symlinks are created with the path stored in the archive (relative or absolute)
				// so that a relative symlink can be safely moved to the final destination
				// during atomic merge without pointing into the staging directory.
				// Hard links require a resolvable path so that link() can locate the target inode.
				$v_resolvedLinkpath = $isSymLink ? $v_linkpath : $v_linkTarget;

				// Remove existing link/file at destination before creating new one.
				if ($v_preexisted && (file_exists($extractedPath) || is_link($extractedPath))) {
					@unlink($extractedPath);
				}

				if (!@$linkMethod($v_resolvedLinkpath, $extractedPath)) {
					$this->_error('Unable to create ' . strtolower($linkType) . ": $extractedPath");
				}
				if ($isSymLink) {
					$v_symlinks[$extractedPath] = $v_header;
				}
				$recordEntryDetail($v_header, $extractedPath);

				// ---------------------------------------------------------------
				// Write — regular file (also TYPE_CONTIGUOUS).
				// ---------------------------------------------------------------
			} else {
				// Replace a symbolic link at the entry's path; writing would follow it.
				if (@is_link($extractedPath)) {
					@unlink($extractedPath);
				}
				$v_dest_file = @fopen($extractedPath, 'wb');
				if ($v_dest_file === false) {
					$this->_error("Error while opening {$extractedPath} in write binary mode");
				}

				$n = (int) floor($v_header['size'] / 512);
				// A truncated archive reads short; the size check below reports it.
				for ($i = 0; $i < $n; $i++) {
					$v_content = $this->_readBlock();
					fwrite($v_dest_file, (string) $v_content, 512);
				}
				if (($v_header['size'] % 512) !== 0) {
					$v_content = $this->_readBlock();
					fwrite($v_dest_file, (string) $v_content, ($v_header['size'] % 512));
				}
				@fclose($v_dest_file);

				// Apply mtime and permissions.
				if ($applyPermissions) {
					@touch($extractedPath, $v_header['mtime']);
					$v_tarFileMode = $this->_archiveMode($v_header);
					$v_effFileMode = $this->getFileModeOverride() ?? $v_tarFileMode;
					if ($v_effFileMode > 0) {
						@chmod($extractedPath, $v_effFileMode);
					}
				}

				// Verify extracted size.
				clearstatcache();
				if (filesize($extractedPath) !== $v_header['size']) {
					$this->_error(
						"Extracted file $extractedPath has incorrect size "
						. filesize($extractedPath) . ' (' . $v_header['size'] . ' expected). '
						. 'Archive may be corrupted.'
					);
				}

				$recordEntryDetail($v_header, $extractedPath);
			}
		} // end while

		// A later entry can replace a component of an earlier symlink's target, so each
		// symlink is resolved again once every entry is in place.
		foreach ($v_symlinks as $v_link => $v_linkHeader) {
			if (!@is_link($v_link) || $this->_isPhysicallyInside($v_link, $v_realDest)) {
				continue;
			}
			$message = 'Symlink target outside extraction directory: ' . trim($v_linkHeader['linkpath'] ?? '');
			if ($this->getStrict()) {
				$this->_error($message);
			}
			@unlink($v_link);
			$recordEntryDetail($v_linkHeader, null, self::REASON_SYMLINK, self::SECURITY_LINKPATH_OUTSIDE_DESTINATION);
		}

		// Apply deferred directory permissions (after all files are in place).
		if ($applyPermissions) {
			foreach ($directoryModes as $dirPath => $mode) {
				if (!@is_link($dirPath)) {
					@chmod($dirPath, $mode);
				}
			}
		}

		return true;
	}

	/**
	 * Extracts the archive directly into the destination directory with conflict
	 * resolution and restore-on-failure.
	 *
	 * When `$p_destPath` is non-empty, a private backup directory path is reserved
	 * adjacent to the destination.  The directory is only created on demand — the
	 * first time a pre-existing file needs to be backed up before overwriting.
	 * Extracting into a new or empty directory therefore never creates it.
	 * On success any backups are discarded; on failure any newly-written files are
	 * removed and the originals are restored so the destination is left in its
	 * pre-extraction state.
	 *
	 * When `$p_destPath` is empty, the archive is scanned in list-only mode with no
	 * backup or write I/O.
	 *
	 * @param string  $p_destPath    Destination directory, or '' for scan-only mode.
	 * @param ?string $p_remove_path Path prefix to strip from archive entries.
	 * @return bool True on success.
	 * @since 4.3.3
	 */
	private function _extractDirect(string $p_destPath, ?string $p_remove_path): bool
	{
		$backupDir = null;
		$backups = [];
		$written = [];
		$preWriteHook = null;

		if ($p_destPath !== '') {
			// Compute the backup directory path.  The directory itself is created on
			// demand — only when the first pre-existing file actually needs to be backed
			// up.  Extracting into a new or empty destination never creates it.
			$backupDir = rtrim($p_destPath, '/\\') . DIRECTORY_SEPARATOR . $this->_backup_dir_name();

			// Pre-write hook: called once for each non-directory entry just before it is
			// written, after all conflict checks pass.  Backs up a file that existed before
			// the extraction to $backupDir and records the write attempt in $written so the
			// failure path knows what to clean up.  A repeated entry keeps the first backup.
			$preWriteHook = function (string $extractedPath, bool $preexisted) use ($backupDir, &$backups, &$written): void {
				if (!isset($written[$extractedPath]) && (file_exists($extractedPath) || is_link($extractedPath))) {
					// Create the backup directory on first use.
					if (!is_dir($backupDir) && !@mkdir($backupDir, self::WORKING_DIR_MODE, true)) {
						$this->_error("Unable to create restore backup directory '$backupDir'");
					}
					// Rename the pre-existing file/link to a deterministic backup path.
					$backupPath = $backupDir . DIRECTORY_SEPARATOR . $this->_backup_filename($extractedPath);
					if (!@rename($extractedPath, $backupPath)) {
						$this->_error("Unable to backup '$extractedPath' before overwrite");
					}
					$backups[$extractedPath] = $backupPath;
				}
				// Track every path we are about to write, regardless of pre-existence.
				$written[$extractedPath] = true;
			};
		}

		$this->_openRead();

		$extractionManifest = [];
		$v_exception = null;
		$v_result = false;
		try {
			$v_result = $this->_extractList(
				$p_destPath !== '' ? $p_destPath : null,
				$extractionManifest,
				null,
				$p_remove_path,
				null,  // conflictMode: use getConflictMode()
				true,  // applyPermissions
				$preWriteHook
			);
		} catch (\Throwable $e) {
			$v_result = false;
			$v_exception = $e;
		}

		$this->_close();

		if ($backupDir !== null) {
			if ($v_result && $v_exception === null) {
				// Success: discard all backups, a replaced directory too, and the backup directory.
				$this->_removeDirectory($backupDir);
			} else {
				// Failure: remove newly-written files and restore original backups.
				foreach ($written as $writtenPath => $unused) {
					// Only unlink files that were not also backed up; for backed-up paths,
					// the rename below will atomically replace whatever was written.
					if (!isset($backups[$writtenPath]) && (file_exists($writtenPath) || is_link($writtenPath))) {
						@unlink($writtenPath);
					}
				}
				foreach ($backups as $origPath => $backupPath) {
					if (file_exists($backupPath) || is_link($backupPath)) {
						@rename($backupPath, $origPath);
					}
				}
			}
			// Remove the (now-empty) backup directory.
			if (is_dir($backupDir)) {
				@rmdir($backupDir);
			}
		}

		$this->_sortManifest($extractionManifest);
		$this->setExtractManifest($extractionManifest);

		if ($this->_tarManifest === null) {
			$this->setManifest($extractionManifest);
		}

		if ($v_exception !== null) {
			throw $v_exception;
		}

		return $v_result;
	}

	// =========================================================================
	// Protected — Backup Helpers
	// =========================================================================

	/**
	 * Returns a unique backup-directory name used during extraction restore.
	 *
	 * A single directory with this name is created adjacent to the destination to
	 * hold backed-up originals during extraction.  Each call returns a different
	 * value to prevent collisions between concurrent operations.
	 *
	 * Override in a subclass or test double to substitute a fixed, known name.
	 *
	 * @return string Unique backup directory name (relative, no separators).
	 * @since 4.3.3
	 */
	protected function _backup_dir_name(): string
	{
		return '.~tar_bkp_' . uniqid('', true) . '~';
	}

	/**
	 * Returns a deterministic backup filename for the given extracted path.
	 *
	 * The name is a SHA-1 hex digest of the full path concatenated with an
	 * underscore and the basename.  This is collision-resistant (two different
	 * paths produce different names) while remaining predictable for the same path.
	 *
	 * Override in a subclass or test double to substitute a fixed, known name.
	 *
	 * @param string $extractedPath Absolute destination path of the file being backed up.
	 * @return string Backup filename (relative, no directory separators).
	 * @since 4.3.3
	 */
	protected function _backup_filename(string $extractedPath): string
	{
		return sha1($extractedPath) . '.' . basename($extractedPath);
	}

	// =========================================================================
	// Private — Atomic Extraction
	// =========================================================================

	/**
	 * Extracts the archive atomically: files land in a private staging directory
	 * first, then are moved into the real destination with conflict resolution.
	 * If extraction into staging fails the destination is untouched.  If the
	 * merge phase fails, any files already overwritten are restored from backups.
	 *
	 * @param string  $p_destPath
	 * @param ?string $p_remove_path
	 * @return bool
	 * @since 4.3.3
	 */
	private function _extractAtomic(string $p_destPath, ?string $p_remove_path): bool
	{
		// Staging directory is placed adjacent to the destination (same filesystem
		// ensures rename() is atomic on POSIX systems).
		$stagingDir = $this->_staging_directory($p_destPath) . DIRECTORY_SEPARATOR . $this->_staging_dir_name($p_destPath);
		if (!@mkdir($stagingDir, self::WORKING_DIR_MODE, true)) {
			$this->_error("Unable to create atomic staging directory '$stagingDir'");
		}

		// Backup directory is adjacent to the destination — the same structure used
		// by _extractDirect() — so that per-file originals can be restored on failure.
		$backupDir = rtrim($p_destPath, '/\\') . DIRECTORY_SEPARATOR . $this->_backup_dir_name();

		$stagingManifest = [];

		try {
			$this->_openRead();
		} catch (\Throwable $e) {
			$this->_removeDirectory($stagingDir);
			throw $e;
		}

		$v_exception = null;
		try {
			// Phase 1: extract everything into staging (fresh dir — no conflicts).
			// Permissions are not applied to staging; _mergeStaging applies them to the
			// final destination, and symlinks keep their original relative paths so they
			// remain valid after being moved out of the staging directory.
			$v_result = $this->_extractList(
				$stagingDir,
				$stagingManifest,
				null,
				$p_remove_path,
				self::CONFLICT_OVERWRITE,  // staging is always fresh
				false                      // $applyPermissions: handled by _mergeStaging
			);
		} catch (\Throwable $e) {
			$v_result = false;
			$v_exception = $e;
		}

		$this->_close();

		if (!$v_result || $v_exception !== null) {
			$this->_removeDirectory($stagingDir);
			if ($v_exception !== null) {
				throw $v_exception;
			}
			return false;
		}

		// Allow subclasses (e.g. test doubles) to inspect the staging directory
		// while it still exists — before the merge moves files to the destination
		// and before cleanup deletes the staging tree.
		$this->_onStagingReady($stagingDir, $stagingManifest);

		// Phase 2: merge staging into destination, applying conflict mode.
		$backups = [];
		try {
			$this->_mergeStaging($stagingDir, $p_destPath, $stagingManifest, $backups, $backupDir);
		} catch (\Throwable $e) {
			// Restore overwritten files from backups, then clean up both dirs.
			foreach ($backups as $origPath => $backupPath) {
				if (file_exists($backupPath)) {
					@rename($backupPath, $origPath);
				}
			}
			$this->_removeDirectory($backupDir);
			$this->_removeDirectory($stagingDir);
			$this->_sortManifest($stagingManifest);
			$this->setExtractManifest($stagingManifest);
			if ($this->_tarManifest === null) {
				$this->setManifest($stagingManifest);
			}
			throw $e;
		}

		// Success: delete backup files, remove backup dir, then remove staging dir.
		foreach ($backups as $backupPath) {
			if (file_exists($backupPath)) {
				@unlink($backupPath);
			}
		}
		$this->_removeDirectory($backupDir);
		$this->_removeDirectory($stagingDir);

		$this->_sortManifest($stagingManifest);
		$this->setExtractManifest($stagingManifest);
		if ($this->_tarManifest === null) {
			$this->setManifest($stagingManifest);
		}

		return true;
	}

	/**
	 * Merges files from $stagingDir into $destDir, applying the active conflict mode.
	 * Files that are overwritten have their originals backed up in $backupDir for rollback.
	 * On completion $manifest entries have their extractedPath updated to point into $destDir.
	 *
	 * The $backupDir is pre-created by _extractAtomic() adjacent to the destination,
	 * using the same structure as _extractDirect() so that rollback works identically
	 * in both modes.
	 *
	 * @param string  $stagingDir  Absolute path to the staging directory root.
	 * @param string  $destDir     Absolute path to the extraction destination.
	 * @param array  &$manifest    Manifest populated by phase-1 extraction.
	 * @param array  &$backups     Map of original-path => backup-path for rollback.
	 * @param string  $backupDir   Absolute path to the pre-created backup directory.
	 * @since 4.3.3
	 */
	private function _mergeStaging(
		string $stagingDir,
		string $destDir,
		array &$manifest,
		array &$backups,
		string $backupDir
	): void {
		$this->_dirCheck($destDir);
		$realDest = $this->_resolvePhysicalPath($destDir);

		$stagingDir = rtrim($stagingDir, '/\\');
		$stagingDirLen = strlen($stagingDir);

		// Directory permissions are applied after all files have been moved so that
		// directories remain writable/traversable during the merge phase.
		$deferredDirModes = [];

		$conflictMode = $this->getConflictMode();

		// For CONFLICT_ERROR pre-scan every file before touching anything.
		if ($conflictMode === self::CONFLICT_ERROR) {
			foreach ($manifest as $entry) {
				if (($entry['typeflag'] ?? 0) === self::TYPE_DIRECTORY) {
					continue;
				}
				if (!isset($entry['extractedPath'])) {
					continue;
				}
				$relPath = substr($entry['extractedPath'], $stagingDirLen);
				$destPath = $destDir . $relPath;
				if (file_exists($destPath) || is_link($destPath)) {
					$this->_error("Conflict: '$destPath' already exists (CONFLICT_ERROR mode)");
				}
			}
		}

		// --- Merge directories first (already sorted before files in manifest). ---
		foreach ($manifest as $mapKey => $entry) {
			if (($entry['typeflag'] ?? 0) !== self::TYPE_DIRECTORY) {
				continue;
			}
			if (!isset($entry['extractedPath'])) {
				continue;
			}
			$relPath = substr($entry['extractedPath'], $stagingDirLen);
			$destPath = $destDir . $relPath;
			if (!$this->_isPhysicallyInside($destPath, $realDest)) {
				$this->_error("Zip Slip path traversal attempt detected through a symbolic link: '$destPath'");
			}
			// Use WORKING_DIR_MODE (traversable during merge); deferred chmod applies the final mode.
			$this->_dirCheck($destPath, self::WORKING_DIR_MODE);

			// Defer directory chmod — applying restrictive modes before files are moved
			// in would prevent traversal of the directory during the merge phase.
			// getDirModeOverride() resolves in priority order: explicit override →
			// Prado::getDefaultDirPermissions() fallback → null (use tar-stored mode).
			$v_tarDirMode = $this->_archiveMode($entry);
			$v_effDirMode = $this->getDirModeOverride() ?? $v_tarDirMode;
			if ($v_effDirMode > 0) {
				$deferredDirModes[$destPath] = $v_effDirMode;
			}

			$manifest[$mapKey]['extractedPath'] = $destPath;
			$manifest[$mapKey]['extracted'] = true;
		}

		$conflictModeFunction = $this->getConflictModeFunction();

		// --- Merge files, symlinks, hardlinks. ---
		foreach ($manifest as $mapKey => $entry) {
			$typeFlag = $entry['typeflag'] ?? self::TYPE_FILE;
			if ($typeFlag === self::TYPE_DIRECTORY) {
				continue;
			}
			if (!isset($entry['extractedPath'])) {
				continue;
			}

			$stagingPath = $entry['extractedPath'];
			$relPath = substr($stagingPath, $stagingDirLen);
			$destPath = $destDir . $relPath;
			if (!$this->_isPhysicallyInside(dirname($destPath), $realDest)) {
				$this->_error("Zip Slip path traversal attempt detected through a symbolic link: '$destPath'");
			}

			$exists = file_exists($destPath) || is_link($destPath);
			$shouldWrite = true;

			if ($exists) {
				$v_conflict_reason = null;
				$shouldWrite = $conflictModeFunction($entry, $destPath, $v_conflict_reason);
				if (!$shouldWrite) {
					$manifest[$mapKey]['reason'] = $v_conflict_reason;
					unset($manifest[$mapKey]['extracted'], $manifest[$mapKey]['extractedPath']);
				}
			}

			if (!$shouldWrite) {
				if (file_exists($stagingPath) || is_link($stagingPath)) {
					@unlink($stagingPath);
				}
				continue;
			}

			// Backup existing file so we can restore it on merge failure.
			// Uses the same backup dir + per-file naming as _extractDirect().
			if ($exists) {
				if (!is_dir($backupDir)) {
					@mkdir($backupDir, self::WORKING_DIR_MODE, true);
				}
				$backupPath = $backupDir . DIRECTORY_SEPARATOR . $this->_backup_filename($destPath);
				if (!@rename($destPath, $backupPath)) {
					$this->_error("Unable to backup '$destPath' for atomic replace");
				}
				$backups[$destPath] = $backupPath;
			}

			// Ensure the parent directory exists in the destination.
			// Use WORKING_DIR_MODE; archive-entry dirs are already in $deferredDirModes
			// and will receive their final mode below.
			$this->_dirCheck(dirname($destPath), self::WORKING_DIR_MODE);

			// Hard link entries: re-create the link relationship in the destination
			// rather than moving the staging copy.  On the same filesystem rename()
			// would preserve the shared inode anyway, but on a cross-filesystem move
			// a plain copy loses it.  Using link() is the only semantically correct
			// path in both cases.
			$moved = false;
			if ($typeFlag === self::TYPE_HARDLINK) {
				$rawLinkpath = trim($entry['linkpath'] ?? '');
				if ($rawLinkpath !== '') {
					$linkTargetDest = $destDir . DIRECTORY_SEPARATOR . ltrim($rawLinkpath, '/\\');
					if (file_exists($linkTargetDest) && $this->_isPhysicallyInside($linkTargetDest, $realDest)
						&& @link($linkTargetDest, $destPath)) {
						@unlink($stagingPath);  // best-effort cleanup of the staging copy
						$moved = true;
					}
				}
			}
			if (!$moved && !$this->_moveFile($stagingPath, $destPath)) {
				$this->_error("Unable to move '$stagingPath' to '$destPath'");
			}

			// Apply mtime and mode to the moved file.  touch() and chmod() follow a
			// symlink, so a moved symlink keeps the mtime and mode it was created with.
			if (!@is_link($destPath)) {
				@touch($destPath, (int) ($entry['mtime'] ?? 0));
				$v_tarFileMode = $this->_archiveMode($entry);
				$v_effFileMode = $this->getFileModeOverride() ?? $v_tarFileMode;
				if ($v_effFileMode > 0) {
					@chmod($destPath, $v_effFileMode);
				}
			}

			$manifest[$mapKey]['extractedPath'] = $destPath;
			$manifest[$mapKey]['extracted'] = true;
		}

		// Apply deferred directory permissions now that all files have been moved in.
		foreach ($deferredDirModes as $dirPath => $mode) {
			if (!@is_link($dirPath)) {
				@chmod($dirPath, $mode);
			}
		}
	}

	/**
	 * Returns the base directory under which staging directories are created.
	 *
	 * Defaults to the destination directory, so the final merge is a rename on the
	 * same filesystem.  Override in a subclass or test double to redirect staging
	 * I/O to a controlled location.
	 *
	 * @since 4.3.3
	 * @param string $p_destPath
	 * @return string Absolute path to the staging parent directory.
	 */
	protected function _staging_directory(string $p_destPath): string
	{
		return rtrim($p_destPath, '/\\');
	}

	/**
	 * Returns a unique name for a new atomic staging directory.
	 *
	 * Each call returns a different name so that concurrent or successive
	 * extractions do not collide.  The name is prefixed with `.prado_tar_stage_`
	 * and suffixed with `.tmp` to aid cleanup scripts.
	 *
	 * @since 4.3.3
	 * @param string $p_destPath
	 * @return string Unique directory name (relative, no separators).
	 */
	protected function _staging_dir_name(string $p_destPath): string
	{
		return uniqid('.tar_stage_') . '.' . basename($this->getTarPath());
	}

	/**
	 * Called after phase-1 (staging extraction) completes successfully and before
	 * phase-2 (_mergeStaging) begins.  The staging directory still contains all
	 * extracted files with WORKING_DIR_MODE permissions and has not yet been
	 * cleaned up.
	 *
	 * The default implementation is a no-op.  Override in a subclass or test
	 * double to inspect staging contents, assert permissions, or inject faults.
	 *
	 * @param string $stagingDir      Absolute path to the staging directory root.
	 * @param array  $stagingManifest Manifest populated by phase-1 extraction.
	 * @since 4.3.3
	 */
	protected function _onStagingReady(string $stagingDir, array $stagingManifest): void
	{
	}

	/**
	 * Moves a file from $from to $to.
	 * Tries rename() first (same-filesystem, atomic); falls back to copy+unlink
	 * or symlink recreation for cross-filesystem moves.
	 *
	 * @param string $from
	 * @param string $to
	 * @return bool
	 */
	private function _moveFile(string $from, string $to): bool
	{
		if (@rename($from, $to)) {
			return true;
		}
		// Cross-filesystem fallback: re-create symlinks, copy regular files.
		if (is_link($from)) {
			$target = @readlink($from);
			if ($target !== false && @symlink($target, $to)) {
				@unlink($from);
				return true;
			}
			return false;
		}
		if (@copy($from, $to)) {
			@unlink($from);
			return true;
		}
		return false;
	}

	/**
	 * Recursively removes a directory and all its contents.
	 *
	 * @param string $dir
	 */
	private function _removeDirectory(string $dir): void
	{
		if (!is_dir($dir)) {
			return;
		}
		$items = @scandir($dir);
		if ($items === false) {
			return;
		}
		foreach ($items as $item) {
			if ($item === '.' || $item === '..') {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $item;
			if (is_link($path) || is_file($path)) {
				@unlink($path);
			} elseif (is_dir($path)) {
				$this->_removeDirectory($path);
			}
		}
		@rmdir($dir);
	}

	// =========================================================================
	// Private — Archive I/O
	// =========================================================================

	/**
	 * Throws an exception with the given message, using the configured exception
	 * class ({@see getExceptionClass()}).  Falls back to `\Exception` when the
	 * stored class is empty, does not exist, or cannot be instantiated with a
	 * single string argument.
	 *
	 * @param string $p_message
	 * @throws \Exception
	 * @return never
	 */
	protected function _error($p_message): never
	{
		$cls = $this->getExceptionClass();
		if (class_exists($cls)) {
			try {
				throw new $cls($p_message);
			} catch (\TypeError) {
				// Class exists but constructor is incompatible; fall through.
			}
		}
		throw new \Exception($p_message);
	}

	/**
	 * Opens the archive for reading, downloading remote URLs to a temp file first.
	 * Detects compression and sets the appropriate stream handle.  A retained temp file
	 * ({@see setRetainTempFile()}) is read instead of the archive.  The tar that CLI
	 * decompression writes, for a local archive too, becomes the temp file, so it is
	 * deleted at the close or, when retained, by the destructor.
	 *
	 * @throws \Exception When the archive cannot be downloaded, decompressed, or opened.
	 */
	private function _openRead(): void
	{
		$isTemporary = false;

		$v_filepath = $this->getTarPath();
		if (($v_retained = $this->getTempPath()) !== null && !str_contains($v_filepath, '://')) {
			$v_filepath = $v_retained;
			$isTemporary = true;
		} elseif (str_starts_with($v_filepath, 'http://')
			|| str_starts_with($v_filepath, 'https://')
			|| str_starts_with($v_filepath, 'ftp://')) {

			$v_temppath = $this->getTempPath();
			if ($v_temppath === null) {
				$v_temppath = $this->_new_local_temppath(null, 'tar');

				$ctx = stream_context_create([
					'http' => ['timeout' => $timeout = $this->getUrlTimeout()],
					'https' => ['timeout' => $timeout],
				]);
				$v_file_from = @fopen($v_filepath, 'rb', false, $ctx);
				if (!$v_file_from) {
					$this->_error("Unable to open in read mode '{$v_filepath}'");
				}
				$v_file_to = @fopen($v_temppath, 'wb');
				if (!$v_file_to) {
					@fclose($v_file_from);
					$this->_error("Unable to open in write mode '{$v_temppath}'");
				}
				while (($v_data = @fread($v_file_from, 1024)) !== false && $v_data !== '') {
					@fwrite($v_file_to, $v_data);
				}
				@fclose($v_file_from);
				@fclose($v_file_to);
				$this->setTempPath($v_temppath);
			}
			$v_filepath = $v_temppath;
			$isTemporary = true;
		}

		$this->setCompression($this->_detectCompression($v_filepath));

		$v_opened = $v_filepath;
		$fileHandle = $this->_openFile($v_filepath, $this->getCompression(), $isTemporary);
		if (is_string($fileHandle)) {
			$this->_error($fileHandle);
		}

		$this->_file = $fileHandle;
		if ($isTemporary || $v_filepath !== $v_opened) {
			$this->setTempPath($v_filepath);
		}
	}

	/**
	 * Returns a full absolute path for a new unique temporary file.
	 *
	 * Combines {@see _local_temp_directory()} and {@see _local_temp_file()} to produce
	 * a path that does not yet exist on disk.  Used when a local copy of a remote or
	 * LZMA-compressed archive must be written to disk before extraction.
	 *
	 * @param string $prefix Optional filename prefix (e.g. `'tar'`, `'lzma'`).
	 * @param ?string $p_tempDir
	 * @param string $basename
	 * @return string Absolute path for a new temp file (not yet created).
	 * @since 4.3.3
	 */
	protected function _new_local_temppath(?string $p_tempDir, string $prefix = '', string $basename = ''): string
	{
		return $this->_local_temp_directory($p_tempDir) . DIRECTORY_SEPARATOR . $this->_local_temp_file($prefix, $basename);
	}

	/**
	 * Returns the directory under which local temporary files are created.
	 *
	 * Defaults to {@see sys_get_temp_dir()}.  Override in a subclass or test
	 * double to redirect temporary file I/O to a controlled location.
	 *
	 * @param ?string $p_tempDir
	 * @return string Absolute path to the local temp file parent directory.
	 * @since 4.3.3
	 */
	protected function _local_temp_directory(?string $p_tempDir = null): string
	{
		if (!empty($p_tempDir)) {
			return $p_tempDir;
		}
		return sys_get_temp_dir();
	}

	/**
	 * Returns a unique filename (relative, no separators) for a new temporary file.
	 *
	 * Each call returns a different name.  The name is suffixed with `.tmp` to
	 * aid cleanup scripts and to make the file type obvious.
	 *
	 * @param string $prefix Optional filename prefix (e.g. `'tar'`, `'lzma'`).
	 * @param string $basename
	 * @return string Unique filename (relative, no directory separators).
	 * @since 4.3.3
	 */
	protected function _local_temp_file(string $prefix = '', string $basename = ''): string
	{
		return uniqid($prefix, true) . (empty($basename) ? '.tmp' : '.' . $basename);
	}

	/**
	 * Opens a (possibly compressed) file for reading and returns the stream handle.
	 *
	 * For gzip and bzip2 the PHP extension is tried first (`gzopen` / `bzopen`).
	 * When the extension is unavailable ({@see _hasDecompressExtension()}) the method
	 * falls back to CLI decompression via {@see _decompressViaCli()}, identical to the
	 * strategy always used for LZMA.
	 * After CLI decompression the resulting plain tar is opened with `fopen` and
	 * `_workingCompression` is set to `COMPRESSION_NONE` so that subsequent read,
	 * seek, and close calls use the plain-file variants.
	 *
	 * When CLI decompression is used, `$filepath` is updated to the decompressed
	 * temp path so that the caller registers it for cleanup; when `$isTemporary`
	 * is true, the compressed source file (e.g. a URL download) is also deleted.
	 *
	 * @param string $filepath     Path to the file; updated in place to the
	 *                             decompressed temp file when CLI decompression is used.
	 * @param int    $compression  One of the COMPRESSION_* constants.
	 * @param bool   $isTemporary  True when $filepath is a downloaded/decompressed temp file.
	 * @return resource|string Resource handle on success; string error message on failure.
	 */
	private function _openFile(string &$filepath, int $compression, bool $isTemporary)
	{
		switch ($compression) {
			case self::COMPRESSION_NONE:
				$handle = @fopen($filepath, 'rb');
				if ($handle === false) {
					return "Unable to open in read binary mode '$filepath'";
				}
				break;

			case self::COMPRESSION_GZIP:
				if (!$this->_hasDecompressExtension($compression)) {
					// PHP zlib extension unavailable — fall back to CLI decompression.
					return $this->_openViaCli($filepath, $compression, $isTemporary);
				}
				$handle = @gzopen($filepath, 'rb');
				if ($handle === false) {
					return "Unable to open gzip in read binary mode '$filepath'";
				}
				break;

			case self::COMPRESSION_BZIP2:
				if (!$this->_hasDecompressExtension($compression)) {
					// PHP bz2 extension unavailable — fall back to CLI decompression.
					return $this->_openViaCli($filepath, $compression, $isTemporary);
				}
				$handle = @bzopen($filepath, 'r');
				if ($handle === false) {
					return "Unable to open bzip2 in read binary mode '$filepath'";
				}
				break;

			default: // COMPRESSION_LZMA
				return $this->_openViaCli($filepath, $compression, $isTemporary);
		}

		$this->_workingCompression = $compression;
		return $handle;
	}

	/**
	 * Indicates whether a PHP extension reads the compression: zlib for gzip and bz2 for
	 * bzip2.  LZMA has none.  Without the extension the archive is decompressed by a
	 * command line tool ({@see _decompressViaCli()}).  Override in a subclass or test
	 * double to select the command line tool.
	 *
	 * @param int $compression One of the COMPRESSION_* constants.
	 * @return bool Whether the PHP extension for the compression is loaded.
	 * @since 4.4.0
	 */
	protected function _hasDecompressExtension(int $compression): bool
	{
		return match ($compression) {
			self::COMPRESSION_GZIP => function_exists('gzopen'),
			self::COMPRESSION_BZIP2 => function_exists('bzopen'),
			default => false,
		};
	}

	/**
	 * Decompresses $filepath with a CLI command ({@see _decompressViaCli()}) and opens the
	 * plain tar it writes.  On success `$filepath` becomes that tar and the working
	 * compression is `COMPRESSION_NONE`.  A tar that cannot be opened is deleted.
	 *
	 * @param string $filepath    Path to the compressed file; updated in place to the
	 *                            decompressed temp file on success.
	 * @param int    $compression One of COMPRESSION_GZIP, COMPRESSION_BZIP2, or COMPRESSION_LZMA.
	 * @param bool   $isTemporary True when $filepath is a temp file to delete after decompression.
	 * @return resource|string The resource handle, or an error message.
	 * @since 4.4.0
	 */
	private function _openViaCli(string &$filepath, int $compression, bool $isTemporary)
	{
		$tempFile = '';
		$err = $this->_decompressViaCli($compression, $filepath, $isTemporary, $tempFile);
		if ($err !== null) {
			return $err;
		}
		$handle = @fopen($tempFile, 'rb');
		if ($handle === false) {
			@unlink($tempFile);
			return "Unable to open the CLI-decompressed archive in read binary mode '$tempFile'";
		}
		$filepath = $tempFile;
		$this->_workingCompression = self::COMPRESSION_NONE;
		return $handle;
	}

	/**
	 * Decompresses a compressed file to a new temporary file using a system CLI command.
	 *
	 * Iterates through {@see CLI_DECOMPRESS_CANDIDATES} for the given compression type,
	 * locates the first available command via `which`, and executes it to stream the
	 * decompressed output into a new temp file.  The command line built is:
	 *
	 *   `<cmd> [flags] <input> > <output>`
	 *
	 * If `$isTemporary` is true the compressed source file (e.g. a URL download temp)
	 * is deleted after successful decompression.
	 *
	 * This is the shared decompression backend used for LZMA (always) and for gzip /
	 * bzip2 when the corresponding PHP extension is unavailable.
	 *
	 * @param int    $compression  One of COMPRESSION_GZIP, COMPRESSION_BZIP2, or
	 *                             COMPRESSION_LZMA.
	 * @param string $filepath     Path to the compressed source file.
	 * @param bool   $isTemporary  True when $filepath is a temp file (e.g. URL download)
	 *                             that should be deleted after decompression.
	 * @param string &$outpath     Receives the absolute path of the decompressed temp
	 *                             file on success.  Unchanged on failure.
	 * @return null|string Null on success; a human-readable error message on failure.
	 * @since 4.3.3
	 */
	private function _decompressViaCli(int $compression, string $filepath, bool $isTemporary, string &$outpath): ?string
	{
		$candidates = self::CLI_DECOMPRESS_CANDIDATES[$compression];

		$cmdPath = null;
		$cmdFlags = null;
		// 'which' is the Unix tool locator; on Windows use 'where' (and take only the first line).
		$isWindows = static::isSystemWindows();
		foreach ($candidates as [$name, $flags]) {
			if ($isWindows) {
				$raw = (string) shell_exec('where ' . escapeshellarg($name) . ' 2>NUL');
				$found = trim(strtok($raw, "\r\n"));
			} else {
				$found = trim((string) shell_exec('which ' . escapeshellarg($name)));
			}
			if ($found !== '') {
				$cmdPath = $found;
				$cmdFlags = $flags;
				break;
			}
		}

		if ($cmdPath === null) {
			$names = array_column($candidates, 0);
			$label = match ($compression) {
				self::COMPRESSION_GZIP => 'gzip',
				self::COMPRESSION_BZIP2 => 'bzip2',
				default => 'LZMA/xz', // COMPRESSION_LZMA
			};
			return 'CLI decompression of ' . $label . ' requires one of: ' . implode(', ', $names);
		}

		$prefix = match ($compression) {
			self::COMPRESSION_GZIP => 'gz',
			self::COMPRESSION_BZIP2 => 'bz2',
			default => 'lzma', // COMPRESSION_LZMA
		};
		$tempFile = $this->_new_local_temppath(null, $prefix, 'tar');

		$cmd = escapeshellarg($cmdPath);
		if ($cmdFlags !== null) {
			$cmd .= ' ' . $cmdFlags;
		}
		$cmd .= ' ' . escapeshellarg($filepath) . ' > ' . escapeshellarg($tempFile);

		$output = [];
		$returnVar = -1;
		exec($cmd, $output, $returnVar);

		if ($returnVar !== 0 || filesize($tempFile) === 0) {
			@unlink($tempFile);
			return $returnVar !== 0
				? "Unable to decompress archive via CLI: command failed (exit $returnVar)"
				: "Unable to decompress archive via CLI: no output written to '$tempFile'";
		}

		if ($isTemporary) {
			@unlink($filepath);
		}

		$outpath = $tempFile;
		return null;
	}

	/**
	 * Closes the active file handle and optionally deletes the temp file.
	 *
	 * @param bool $forceClearTemp Delete temp file regardless of retainTempFile setting.
	 * @return bool
	 */
	private function _close(bool $forceClearTemp = false): bool
	{
		$result = false;

		if ($this->_file !== null) {
			if ($this->_workingCompression === self::COMPRESSION_GZIP) {
				$result = @gzclose($this->_file);
			} elseif ($this->_workingCompression === self::COMPRESSION_BZIP2) {
				$result = @bzclose($this->_file);
			} else {
				$result = @fclose($this->_file);
			}
			$this->_file = null;
		}

		if ($forceClearTemp || !$this->getRetainTempFile()) {
			$this->clearTempFile();
		}

		$this->_workingCompression = self::COMPRESSION_NONE;

		return $result;
	}

	/**
	 * Closes the file handle, clears temp files, and blanks the tarname.
	 * Called from the destructor.
	 *
	 * @return bool
	 * @since 4.3.3
	 */
	private function _completeTarFile(): bool
	{
		$result = $this->_close(true);
		$this->setTarPath('');
		return $result;
	}

	/**
	 * Reads one 512-byte block from the archive.
	 *
	 * @return null|false|string The block data, null at end-of-file, false on no handle.
	 */
	private function _readBlock()
	{
		if ($this->_file === null) {
			return false;
		}

		if ($this->_workingCompression === self::COMPRESSION_GZIP) {
			$v_block = @gzread($this->_file, 512);
		} elseif ($this->_workingCompression === self::COMPRESSION_BZIP2) {
			$v_block = @bzread($this->_file, 512);
		} else {
			$v_block = @fread($this->_file, 512);
		}

		if ($v_block === '') {
			return null;
		}
		return $v_block;
	}

	/**
	 * Skips $p_len data blocks (512 bytes each) in the open archive stream.
	 *
	 * @param int $p_len Number of blocks to skip.
	 */
	private function _jumpBlock(int $p_len): void
	{
		$bytesToSkip = $p_len * 512;
		if ($this->_workingCompression === self::COMPRESSION_GZIP) {
			@gzread($this->_file, $bytesToSkip);
		} elseif ($this->_workingCompression === self::COMPRESSION_BZIP2) {
			@bzread($this->_file, $bytesToSkip);
		} else {
			@fseek($this->_file, @ftell($this->_file) + $bytesToSkip);
		}
	}

	// =========================================================================
	// Private — Compression Detection
	// =========================================================================

	/**
	 * Detects the compression format of $tarname using magic bytes (local files)
	 * or file-extension heuristics (URLs / unavailable files).
	 *
	 * Detection is format-only: the method does not probe for PHP extensions or
	 * CLI tools.  If neither a PHP extension nor a CLI command is available for the
	 * detected format, {@see _openFile()} will surface an appropriate error.
	 *
	 * @param string $tarname Archive path or URL.
	 * @return int One of the COMPRESSION_* constants.
	 * @since 4.3.3
	 */
	private function _detectCompression(string $tarname): int
	{
		$isUrl = str_starts_with($tarname, 'http://')
			|| str_starts_with($tarname, 'https://')
			|| str_starts_with($tarname, 'ftp://');
		$handle = $isUrl ? false : @fopen($tarname, 'rb');

		if ($handle) {
			$magic = fread($handle, 6);
			fclose($handle);

			if ($magic !== false && strlen($magic) >= 2) {
				$bytes = array_values(unpack('C6', str_pad($magic, 6, "\x00")));

				if ($bytes[0] === 0x1f && $bytes[1] === 0x8b) {
					return self::COMPRESSION_GZIP;
				}
				if ($bytes[0] === 0x42 && $bytes[1] === 0x5a) {
					return self::COMPRESSION_BZIP2;
				}
				if ($bytes[0] === 0xfd && strlen($magic) >= 6 && $magic === "\xfd\x37\x7a\x58\x5a\x00") {
					return self::COMPRESSION_LZMA;
				}
			}
		}

		$lower = strtolower($tarname);
		if (str_ends_with($lower, '.tar.gz') || str_ends_with($lower, '.tgz')) {
			return self::COMPRESSION_GZIP;
		}
		if (str_ends_with($lower, '.tar.bz2') || str_ends_with($lower, '.tbz2')) {
			return self::COMPRESSION_BZIP2;
		}
		if (str_ends_with($lower, '.tar.xz') || str_ends_with($lower, '.txz')) {
			return self::COMPRESSION_LZMA;
		}

		return self::COMPRESSION_NONE;
	}

	// =========================================================================
	// Private — TAR Parsing
	// =========================================================================

	/**
	 * Reads and parses a 512-byte tar header block into $v_header.
	 *
	 * The end-of-archive block leaves `filepath` empty.
	 *
	 * @param string $v_binary_data 512-byte header block.
	 * @param array  &$v_header     Receives parsed fields.
	 * @throws \Exception On a block that is not 512 bytes or a checksum mismatch.
	 */
	private function _readHeader(string $v_binary_data, array &$v_header): void
	{
		if (strlen($v_binary_data) !== 512) {
			$this->_error('Invalid block size : ' . strlen($v_binary_data));
		}

		// Compute unsigned-sum checksum (bytes 148-155 treated as spaces).
		$v_checksum = 0;
		for ($i = 0; $i < 148; $i++) {
			$v_checksum += ord($v_binary_data[$i]);
		}
		$v_checksum += 8 * 32; // 8 space bytes
		for ($i = 156; $i < 512; $i++) {
			$v_checksum += ord($v_binary_data[$i]);
		}

		$v_data = unpack(
			'a100tarpath/a8mode/a8uid/a8gid/a12size/a12mtime/'
			. 'a8checksum/a1typeflag/a100tarlink/a6magic/a2version/'
			. 'a32uname/a32gname/a8devmajor/a8devminor',
			$v_binary_data
		);

		// A corrupt header holds other bytes; octdec() skips them and the checksum mismatches.
		$v_header['checksum'] = @octdec(trim($v_data['checksum']));
		if ($v_header['checksum'] !== $v_checksum) {
			$v_header['filepath'] = '';
			// Last two 512-byte blocks are all-NUL (end-of-archive marker).
			if ($v_checksum === 256 && $v_header['checksum'] === 0) {
				return;
			}
			$this->_error(
				'Invalid checksum for file "' . $v_data['tarpath']
				. '" : ' . $v_checksum . ' calculated, '
				. $v_header['checksum'] . ' expected'
			);
		}

		// Decode typeflag.
		$rawTypeflag = str_replace("\x00", '', $v_data['typeflag']);
		if ($rawTypeflag === '') {
			$typeFlag = self::TYPE_FILE;
		} elseif ($rawTypeflag >= '0' && $rawTypeflag <= '9') {
			$typeFlag = (int) $rawTypeflag;
		} else {
			$typeFlag = ord($rawTypeflag[0]);
		}

		$tarpath = trim($v_data['tarpath']);
		// A path that climbs above the root keeps its raw form, which is unsafe.
		$tarpath_norm = $this->_normalizePath($tarpath) ?? $tarpath;
		$filepath = $this->_toSystemSpecificPath($tarpath);
		$filepath_norm = $this->_toSystemSpecificPath($tarpath_norm);

		//	$filepath_norm doesn't need the trailing DIRECTORY_SEPARATOR.
		if ($typeFlag === self::TYPE_DIRECTORY) {	// But add it here
			$tarpath_norm .= '/';
		}

		$tarlink = trim($v_data['tarlink']);
		$tarlink_norm = $this->_normalizePath($tarlink) ?? $tarlink;
		$linkpath = $this->_toSystemSpecificPath($tarlink);
		$linkpath_norm = $this->_toSystemSpecificPath($tarlink_norm);

		$v_header['typeflag'] = $typeFlag;
		$v_header['tarpath'] = $tarpath;  // Raw POSIX path as stored in the tar header.
		$v_header['tarpath_norm'] = strlen($tarpath) ? $tarpath_norm : '';
		$v_header['filesafe'] = $this->_isRelativePathSafe($tarpath_norm);
		$v_header['filepath'] = $filepath;  // OS-native path for filesystem ops.
		$v_header['filepath_norm'] = strlen($filepath) ? $filepath_norm : '';
		$v_header['filename'] = basename($filepath_norm);  // Entry basename.
		$v_header['mode'] = OctDec(trim($v_data['mode']));
		$v_header['uid'] = OctDec(trim($v_data['uid']));
		$v_header['gid'] = OctDec(trim($v_data['gid']));
		$v_header['size'] = OctDec(trim($v_data['size']));
		$v_header['mtime'] = OctDec(trim($v_data['mtime']));
		$v_header['tarlink'] = $tarlink;  // Raw POSIX link target as stored in the tar header.
		$v_header['tarlink_norm'] = strlen($tarlink) ? $tarlink_norm : '';
		$v_header['linksafe'] = '';//$this->_isRelativePathSafe((string) ($tarlink_norm ?? ''));
		$v_header['linkpath'] = '';//$linkpath;  // OS-native link target for filesystem ops.
		$v_header['linkpath_norm'] = '';//$linkpath_norm;
		$v_header['linkname'] = '';//basename($linkpath_norm);  // Link target basename.
		$v_header['uname'] = trim($v_data['uname']);
		$v_header['gname'] = trim($v_data['gname']);
		$v_header['device'] = in_array($typeFlag, [self::TYPE_CHAR_SPECIAL, self::TYPE_BLOCK_SPECIAL], true);

		switch ($typeFlag) {
			case self::TYPE_DIRECTORY:
				$v_header['size'] = 0;
				break;
			case self::TYPE_SYMLINK:
			case self::TYPE_HARDLINK:
				$v_header['linksafe'] = $this->_isRelativePathSafe($tarlink_norm);
				$v_header['linkpath'] = $linkpath;  // OS-native link target for filesystem ops.
				$v_header['linkpath_norm'] = strlen($linkpath) ? $linkpath_norm : '';
				$v_header['linkname'] = basename($linkpath_norm);  // Link target basename.
				break;
		}

		$v_header['type'] = match ($typeFlag) {
			self::TYPE_DIRECTORY => 'directory',
			self::TYPE_SYMLINK => 'symlink',
			self::TYPE_HARDLINK => 'hardlink',
			self::TYPE_CHAR_SPECIAL => 'char_device',
			self::TYPE_BLOCK_SPECIAL => 'block_device',
			self::TYPE_FIFO => 'fifo',
			default => 'file',
		};
	}

	/**
	 * Converts a POSIX-style path to the OS-native equivalent by replacing every
	 * `/` with {@see DIRECTORY_SEPARATOR}.  On Linux/macOS this is a no-op;
	 * on Windows forward slashes become backslashes.
	 *
	 * @param string $path POSIX-style path.
	 * @return string OS-native path.
	 * @since 4.3.3
	 */
	private function _toSystemSpecificPath(string $path): string
	{
		return str_replace('/', DIRECTORY_SEPARATOR, $path);
	}

	/**
	 * Reads the data block of the GNU long-name ('L') or long-link ('K') header in
	 * $v_header and returns it without its trailing NUL bytes.
	 *
	 * @param array $v_header Parsed long header.
	 * @throws \Exception When the declared size exceeds {@see MAX_LONG_NAME_LENGTH}.
	 * @return string The long name or long link target.
	 * @since 4.4.0
	 */
	private function _readLongData(array $v_header): string
	{
		if ($v_header['size'] > self::MAX_LONG_NAME_LENGTH) {
			$this->_error('GNU long name of ' . $v_header['size'] . ' bytes exceeds the limit of ' . self::MAX_LONG_NAME_LENGTH . ' bytes');
		}
		$v_data = '';
		$n = (int) ceil($v_header['size'] / 512);
		for ($i = 0; $i < $n; $i++) {
			$v_data .= $this->_readBlock();
		}
		return rtrim($v_data, "\x00");
	}

	/**
	 * Stores the GNU long name $tarfile as the entry path of $v_header.  An empty long
	 * name is refused.
	 *
	 * @param array  &$v_header Entry header that the long name applies to.
	 * @param string $tarfile   Long name from the 'L' data block.
	 * @since 4.4.0
	 */
	private function _applyLongName(array &$v_header, string $tarfile): void
	{
		if ($tarfile === '') {
			$this->_error('The GNU long name is empty');
		}
		$tarpath_norm = $this->_normalizePath($tarfile) ?? $tarfile;
		$filepath_norm = $this->_toSystemSpecificPath($tarpath_norm);
		//	$filepath_norm doesn't need the trailing DIRECTORY_SEPARATOR.
		if ($v_header['typeflag'] === self::TYPE_DIRECTORY) {	// But add it here
			$tarpath_norm .= '/';
		}
		$v_header['tarpath'] = $tarfile;
		$v_header['tarpath_norm'] = $tarpath_norm;
		$v_header['filesafe'] = $this->_isRelativePathSafe($tarpath_norm);
		$v_header['filepath'] = $this->_toSystemSpecificPath($tarfile);
		$v_header['filepath_norm'] = $filepath_norm;
		$v_header['filename'] = basename($filepath_norm);
	}

	/**
	 * Stores the GNU long link $tarfile as the link target of $v_header.  An empty
	 * long link leaves a link without a target.
	 *
	 * @param array  &$v_header Entry header that the long link applies to.
	 * @param string $tarfile   Link target from the 'K' data block.
	 * @since 4.4.0
	 */
	private function _applyLongLink(array &$v_header, string $tarfile): void
	{
		$tarlink_norm = $this->_normalizePath($tarfile) ?? $tarfile;
		$linkpath_norm = $this->_toSystemSpecificPath($tarlink_norm);
		$v_header['tarlink'] = $tarfile;
		$v_header['tarlink_norm'] = strlen($tarfile) ? $tarlink_norm : '';
		$v_header['linksafe'] = $this->_isRelativePathSafe($tarlink_norm);
		$v_header['linkpath'] = $this->_toSystemSpecificPath($tarfile);
		$v_header['linkpath_norm'] = strlen($tarfile) ? $linkpath_norm : '';
		$v_header['linkname'] = basename($linkpath_norm);
	}

	/**
	 * Handles GNU long-name ('L') and long-link ('K') extension headers.  The headers
	 * before an entry are read in any order, then the next header is read into
	 * $v_header and given the long name and long link.  GNU tar writes both for a link
	 * whose name and target exceed 100 bytes.  A repeated header replaces the earlier
	 * one.  An archive that ends, or reaches its end-of-archive blocks, before the
	 * entry is refused, as is an empty long name.  An empty long link leaves a link
	 * without a target.  A read error throws.  A subclass returns true to stop reading
	 * the archive.
	 *
	 * @param array &$v_header Header just read; receives the entry the long headers describe.
	 * @return bool True to stop reading the archive; false to continue.
	 * @since 4.3.3
	 */
	protected function processLongHeader(array &$v_header): bool
	{
		$longName = null;
		$longLink = null;
		while (in_array($v_header['typeflag'], [self::TYPE_GNU_LONG_NAME, self::TYPE_GNU_LONG_LINK], true)) {
			if ($v_header['typeflag'] === self::TYPE_GNU_LONG_NAME) {
				$longName = $this->_readLongData($v_header);
			} else {
				$longLink = $this->_readLongData($v_header);
			}
			$v_binary_data = $this->_readBlock();
			if (is_string($v_binary_data)) {
				$this->_readHeader($v_binary_data, $v_header);
			}
			if (!is_string($v_binary_data) || $v_header['filepath'] === '') {
				$this->_error('No entry follows the GNU long name');
			}
		}
		if ($longName !== null) {
			$this->_applyLongName($v_header, $longName);
		}
		if ($longLink !== null) {
			$this->_applyLongLink($v_header, $longLink);
		}

		return false;
	}

	// =========================================================================
	// Private — Path Security
	// =========================================================================

	/**
	 * Returns true when $path contains no traversal sequences that could escape
	 * a containing directory (no '..', no leading '/', no Windows drive letter).
	 *
	 * @param string $path
	 * @return bool
	 * @since 4.3.3
	 */
	private function _isRelativePathSafe(string $path): bool
	{
		if ($path === '') {
			return false;
		}
		if ($path[0] === '/' || $path[0] === '\\') {
			return false;
		}
		if (strlen($path) >= 3 && $path[1] === ':') {
			return false;
		}
		foreach (preg_split('/[\/\\\\]/', $path) as $part) {
			if ($part === '..') {
				return false;
			}
		}
		return true;
	}

	/**
	 * Returns true when $v_filepath is contained within $p_destPath after
	 * normalisation.  Prevents Zip Slip attacks.  A path that climbs above the
	 * root is not contained.
	 *
	 * @param string $v_filepath
	 * @param string $p_destPath
	 * @return bool
	 * @since 4.3.3
	 */
	private function _validatePathSecurity(string $v_filepath, string $p_destPath): bool
	{
		$normalizedFilePath = $this->_normalizePath($v_filepath);
		$normalizedDestPath = $this->_normalizePath($p_destPath);

		if ($normalizedFilePath === null || $normalizedDestPath === null) {
			return false;
		}

		return str_starts_with($normalizedFilePath . '/', $normalizedDestPath . '/');
	}

	/**
	 * Returns true when $v_linkpath, resolved relative to $v_dir, is contained
	 * within $p_destPath.
	 *
	 * @param string  $v_linkpath  Link target (absolute or relative).
	 * @param string  $v_dir       Directory where the link file lives.
	 * @param string  $p_destPath  Extraction root.
	 * @return bool
	 * @since 4.3.3
	 */
	private function _validateLinkTarget(string $v_linkpath, string $v_dir, string $p_destPath): bool
	{
		if ($v_linkpath === '') {
			return false;
		}
		if (!in_array($v_linkpath[0], ['/', DIRECTORY_SEPARATOR], true)) {
			$v_linkpath = $v_dir . DIRECTORY_SEPARATOR . $v_linkpath;
		}
		return $this->_validatePathSecurity($v_linkpath, $p_destPath);
	}

	/**
	 * Returns true when $path, after every symbolic link on disk is resolved, names
	 * $realDest or a path below it.
	 *
	 * @param string  $path     Path to check (absolute, or relative to the working directory).
	 * @param ?string $realDest Physical destination from {@see _resolvePhysicalPath()}; null fails every check.
	 * @return bool
	 * @since 4.4.0
	 */
	private function _isPhysicallyInside(string $path, ?string $realDest): bool
	{
		if ($realDest === null) {
			return false;
		}
		$resolved = $this->_resolvePhysicalPath($path);
		if ($resolved === null) {
			return false;
		}
		return $resolved === $realDest || str_starts_with($resolved, rtrim($realDest, '/') . '/');
	}

	/**
	 * Resolves $path to the physical path it names, following each symbolic link that
	 * exists, dangling ones included.  Components below the deepest existing one are not
	 * links, so they are joined lexically.  The result uses '/' separators.
	 *
	 * @param string $path  Path to resolve.
	 * @param int    $depth Links followed so far.
	 * @return ?string The physical path, or null for a link loop, an unreadable link,
	 *   or a path that climbs above the root.
	 * @since 4.4.0
	 */
	protected function _resolvePhysicalPath(string $path, int $depth = 0): ?string
	{
		if ($depth > self::MAX_LINK_DEPTH) {
			return null;
		}
		$suffix = '';
		$probe = $path;
		while (!@file_exists($probe)) {
			if (@is_link($probe)) {
				$target = @readlink($probe);
				if ($target === false) {
					return null;
				}
				if (!$this->_isAbsolutePath($target)) {
					$target = dirname($probe) . DIRECTORY_SEPARATOR . $target;
				}
				$resolved = $this->_resolvePhysicalPath($target, $depth + 1);
				return $resolved === null ? null : $this->_normalizePath($resolved . $suffix);
			}
			$parent = dirname($probe);
			if ($parent === $probe) {
				return null;
			}
			$suffix = '/' . basename($probe) . $suffix;
			$probe = $parent;
		}
		$real = @realpath($probe);
		if ($real === false) {
			return null;
		}
		return $this->_normalizePath($real . $suffix);
	}

	/**
	 * Returns true when $path is absolute: it starts with a separator or a Windows drive letter.
	 *
	 * @param string $path
	 * @return bool
	 * @since 4.4.0
	 */
	private function _isAbsolutePath(string $path): bool
	{
		return preg_match('/^(?:[\/\\\\]|[A-Za-z]:)/', $path) === 1;
	}

	/**
	 * Resolves '.' and '..' sequences in $path without touching the filesystem.
	 * Returns null when the path tries to escape its root (e.g. '/../').
	 *
	 * @param ?string $path
	 * @return ?string
	 */
	protected function _normalizePath(?string $path): ?string
	{
		if ($path === null) {
			return null;
		}

		// Normalise Windows backslashes so both separator styles are handled.
		$path = str_replace('\\', '/', $path);

		$isAbsolute = str_starts_with($path, '/');
		$parts = explode('/', $path);
		$stack = [];

		foreach ($parts as $part) {
			if ($part === '' || $part === '.') {
				continue;
			}
			if ($part !== '..') {
				$stack[] = $part;
				continue;
			}
			if (!empty($stack) && end($stack) !== '..') {
				array_pop($stack);
			} else {
				if ($isAbsolute) {
					return null;
				}
				$stack[] = '..';
			}
		}

		$result = implode('/', $stack);
		if ($isAbsolute) {
			$result = '/' . $result;
		}

		// An absolute result holds at least '/'.
		return $result === '' ? '.' : $result;
	}

	/**
	 * Returns $path with its '.' and '..' segments resolved lexically when it climbs
	 * above the root; a '..' at the root stays at the root, as the filesystem resolves
	 * it.  Any other path is returned unchanged, since the entry checks normalize it.
	 *
	 * @param string $path Extraction destination.
	 * @return string The destination, below the root.
	 * @since 4.4.0
	 */
	private function _normalizeDestination(string $path): string
	{
		if ($this->_normalizePath($path) !== null) {
			return $path;
		}
		$stack = [];
		foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
			if ($part === '..') {
				array_pop($stack);
			} elseif ($part !== '' && $part !== '.') {
				$stack[] = $part;
			}
		}
		return '/' . implode('/', $stack);
	}

	/**
	 * Indicates whether the platform is Windows.  The extractor calls it through `static`,
	 * so a subclass selects the platform's path handling and command lookup.
	 * @return bool If the platform is Windows.
	 */
	protected static function isSystemWindows(): bool
	{
		return strncasecmp(PHP_OS, 'WIN', 3) === 0;
	}

	/**
	 * Normalizes path separators and removes Windows drive letters.
	 *
	 * @param string $p_destPath
	 * @param bool   $p_remove_disk_letter
	 * @return string
	 */
	protected function _translateWinPath(string $p_destPath, bool $p_remove_disk_letter = true): string
	{
		if (!static::isSystemWindows()) {
			return $p_destPath;
		}
		if ($p_remove_disk_letter && ($v_position = strpos($p_destPath, ':')) !== false) {
			$p_destPath = substr($p_destPath, $v_position + 1);
		}
		return str_replace('\\', '/', $p_destPath);
	}

	// =========================================================================
	// Private — Manifest Helpers
	// =========================================================================

	/**
	 * Finds the canonical key for $path in the clean manifest, triggering a lazy
	 * scan if the manifest has not yet been populated.
	 *
	 * @param string $path
	 * @return ?string The matching key, or null if not found.
	 * @since 4.3.3
	 */
	private function _findManifestKey(string $path): ?string
	{
		if ($this->_tarManifest === null) {
			$this->getManifest();
		}
		// Manifest keys always use POSIX forward-slash; normalise Windows backslashes.
		$path = str_replace('\\', '/', $path);
		if (isset($this->_tarManifest[$path])) {
			return $path;
		}
		// Try adding a trailing slash (directory key convention).
		$withSep = rtrim($path, '/') . '/';
		if (isset($this->_tarManifest[$withSep])) {
			return $withSep;
		}
		// Try without trailing slash (file key convention).
		$withoutSep = rtrim($path, '/');
		if ($withoutSep !== $path && isset($this->_tarManifest[$withoutSep])) {
			return $withoutSep;
		}
		return null;
	}

	/**
	 * Finds the canonical key for $path in the extraction manifest.
	 *
	 * @param string $path
	 * @return ?string
	 * @since 4.3.3
	 */
	private function _findExtractManifestKey(string $path): ?string
	{
		if ($this->_tarExtractManifest === null) {
			return null;
		}
		// Extraction manifest keys always use POSIX forward-slash; normalise Windows backslashes.
		$path = str_replace('\\', '/', $path);
		if (isset($this->_tarExtractManifest[$path])) {
			return $path;
		}
		// Try adding a trailing slash (directory key convention).
		$withSep = rtrim($path, '/') . '/';
		if (isset($this->_tarExtractManifest[$withSep])) {
			return $withSep;
		}
		// Try without trailing slash (file key convention).
		$withoutSep = rtrim($path, '/');
		if ($withoutSep !== $path && isset($this->_tarExtractManifest[$withoutSep])) {
			return $withoutSep;
		}
		return null;
	}

	/**
	 * Sorts $manifest so that entries are ordered alphabetically, with each
	 * directory appearing immediately before its own children.
	 *
	 * Example:
	 *   a_file.txt
	 *   b_file.txt
	 *   c_dir/
	 *   c_dir/a_file.txt
	 *   c_dir/b_file.txt
	 *   d_file.txt
	 *
	 * This is achieved by stripping the trailing `'/'` from directory keys
	 * before comparing, so `c_dir/` and `c_dir/a_file.txt` compare as `c_dir`
	 * vs `c_dir/a_file.txt` — making the directory sort just before its children.
	 * Manifest keys always use POSIX `'/'`; `DIRECTORY_SEPARATOR` is not used.
	 *
	 * @param array &$manifest
	 * @since 4.3.3
	 */
	private function _sortManifest(array &$manifest): void
	{
		if (empty($manifest)) {
			return;
		}
		uksort($manifest, static function (string $a, string $b): int {
			// Strip trailing '/' so 'c_dir/' compares as 'c_dir', causing it to
			// sort immediately before 'c_dir/child.txt'.  Manifest keys always use
			// POSIX forward-slash; DIRECTORY_SEPARATOR is not used here.
			$aCmp = rtrim($a, '/');
			$bCmp = rtrim($b, '/');
			$cmp = strcmp($aCmp, $bCmp);
			if ($cmp !== 0) {
				return $cmp;
			}
			// Tie: same path after stripping (e.g. a file named 'foo' alongside a
			// directory 'foo/').  The directory entry sorts first.
			return str_ends_with($a, '/') ? -1 : 1;
		});
	}

	// =========================================================================
	// Private — Filesystem Helpers
	// =========================================================================

	/**
	 * Ensures that $p_dir exists, creating it (and any missing parents) if needed.
	 *
	 * @param string   $p_dir
	 * @param null|int $workingMode  Mode to use when creating a new directory.  Pass
	 *                               `0o755` (or another traversable mode) when a
	 *                               deferred-chmod mechanism will apply the final mode
	 *                               later; omit to use {@see getDirModeOverride()}.
	 *                               This is used for intermediate parent directories
	 *                               that have no explicit archive entry.
	 * @return bool True when the directory exists or was successfully created.
	 */
	protected function _dirCheck(string $p_dir, ?int $workingMode = null): bool
	{
		if (@is_dir($p_dir) || $p_dir === '') {
			return true;
		}

		$p_parent_dir = dirname($p_dir);
		if ($p_parent_dir !== $p_dir && $p_parent_dir !== '' && !$this->_dirCheck($p_parent_dir, $workingMode)) {
			return false;
		}

		$v_dirMode = $workingMode ?? $this->getDirModeOverride() ?? static::DEFAULT_DIR_MODE;
		if (!@mkdir($p_dir, $v_dirMode)) {
			$this->_error("Unable to create directory '$p_dir'");
		}
		@chmod($p_dir, $v_dirMode);

		return true;
	}

}
