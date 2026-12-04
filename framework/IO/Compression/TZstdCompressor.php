<?php

/**
 * TZstdCompressor class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Compression;

/**
 * TZstdCompressor class.
 *
 * Wraps the Zstandard (zstd) functions for the `zstd` format: a modern codec that reaches
 * gzip-class ratios at much higher speed, and higher ratios at comparable speed.  It is the
 * HTTP `Content-Encoding: zstd` coding.  The functions live in the optional `zstd`
 * extension, so {@see isAvailable()} reports whether the codec can run before it is used;
 * the framework never bundles a fallback implementation.
 *
 * The compression level runs 1..22 (higher is smaller and slower); -1 selects
 * {@see DEFAULT_LEVEL}, the zstd default.
 *
 * With a maximum length, {@see decompress()} first decodes the data incrementally in
 * steps of {@see MEASURE_STEP} bytes, counting the output and discarding it, and then
 * decodes it whole.  Data the incremental decoder rejects, such as bytes after the last
 * frame, is rejected under a maximum.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TZstdCompressor extends TBuiltinCompressor
{
	/** The wire-format name (the HTTP content-coding token). */
	public const NAME = 'zstd';

	/** The backing PHP extension. */
	protected const EXTENSION = 'zstd';

	/** The lowest zstd compression level. */
	public const MIN_LEVEL = 1;

	/** The highest zstd compression level. */
	public const MAX_LEVEL = 22;

	/** The zstd compression level used when no explicit level is given. */
	public const DEFAULT_LEVEL = 3;

	/**
	 * The compressed bytes measured per step.  A 4-byte zstd block expands to at most
	 * 128 KiB, so one step yields at most 4 MiB.
	 */
	protected const MEASURE_STEP = 128;

	/**
	 * Compresses with zstd_compress.
	 * @param string $data The raw bytes.
	 * @param int $level The compression level 1..22, or -1 for {@see DEFAULT_LEVEL}.
	 * @return false|string The zstd bytes, or false on failure.
	 */
	protected static function encode(string $data, int $level): string|false
	{
		$level = ($level < self::MIN_LEVEL || $level > self::MAX_LEVEL) ? self::DEFAULT_LEVEL : $level;
		return @zstd_compress($data, $level);
	}

	/**
	 * Decompresses with zstd_uncompress, after measuring the output when a maximum is set.
	 * @param string $data The zstd bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @throws \Prado\Exceptions\TIOException When the output passes $maxLength.
	 * @return false|string The raw bytes, or false on failure.
	 */
	protected static function decode(string $data, int $maxLength): string|false
	{
		if ($maxLength > 0) {
			$context = zstd_uncompress_init();
			if (!static::measure($data, $maxLength, static::MEASURE_STEP, fn (string $chunk) => @zstd_uncompress_add($context, $chunk))) {
				return false;
			}
		}
		return @zstd_uncompress($data);
	}
}
