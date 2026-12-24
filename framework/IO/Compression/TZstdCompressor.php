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
 * Decompression accepts what the `zstd` command accepts.  The data is one or more frames,
 * and concatenated frames decode to their concatenated data; a skippable frame decodes to
 * nothing.  Empty input, a frame cut off at any point, and any byte after the last frame are
 * rejected.  PHP's `zstd_uncompress` is laxer: it decodes the first frame only and returns
 * the data decoded so far for a truncated one.  The codec therefore finds where each frame
 * ends with {@see frameLength()} and decodes the frames one at a time.
 *
 * With a maximum length, {@see decompress()} first decodes each frame incrementally in
 * steps of {@see MEASURE_STEP} bytes, counting the output and discarding it, and then
 * decodes it whole.  Without a maximum, `zstd_uncompress` allocates the content size a frame
 * declares before it decodes, so pass a maximum for data from an untrusted source.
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

	/** The bytes that start a frame (RFC 8878, section 3.1.1). */
	private const FRAME_MAGIC = "\x28\xb5\x2f\xfd";

	/** The pattern of the bytes that start a skippable frame (RFC 8878, section 3.1.2). */
	private const SKIPPABLE_PATTERN = '/\G[\x50-\x5f]\x2a\x4d\x18/';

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
	 * Decompresses each frame in turn with zstd_uncompress, after measuring its output when
	 * a maximum is set.
	 * @param string $data The zstd bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @throws \Prado\Exceptions\TIOException When the output passes $maxLength.
	 * @return false|string The raw bytes, or false when a frame is corrupt or incomplete or
	 *   other data follows the last frame.
	 */
	protected static function decode(string $data, int $maxLength): string|false
	{
		$result = '';
		$offset = 0;
		do {
			$length = self::frameLength($data, $offset);
			if ($length === 0) {
				return false;
			}
			if (!self::isSkippable($data, $offset)) {
				$output = self::decodeFrame(substr($data, $offset, $length), $maxLength, strlen($result));
				if ($output === false) {
					return false;
				}
				$result .= $output;
			}
			$offset += $length;
		} while ($offset < strlen($data));
		return $result;
	}

	/**
	 * Decompresses one whole frame, after measuring its output when a maximum is set.
	 * @param string $frame The bytes of the frame.
	 * @param int $maxLength The largest decompressed length of all frames in bytes, or 0 for no limit.
	 * @param int $decoded The bytes decoded from the frames before it.
	 * @throws \Prado\Exceptions\TIOException When the output passes $maxLength.
	 * @return false|string The raw bytes, or false when the frame is corrupt.
	 */
	private static function decodeFrame(string $frame, int $maxLength, int $decoded): string|false
	{
		if ($maxLength > 0) {
			$context = zstd_uncompress_init();
			if (!static::measure($frame, $maxLength, static::MEASURE_STEP, fn (string $chunk) => @zstd_uncompress_add($context, $chunk), $decoded)) {
				return false;
			}
		}
		return @zstd_uncompress($frame);
	}

	/**
	 * Returns the length of the frame at an offset from its headers (RFC 8878, section 3.1).
	 * A frame is a header, blocks up to the one marked last, and an optional checksum.
	 * @param string $data The zstd bytes.
	 * @param int $offset The offset of the frame.
	 * @return int The frame's length in bytes, or 0 when no whole frame is at the offset.
	 */
	private static function frameLength(string $data, int $offset): int
	{
		$available = strlen($data) - $offset;
		if (self::isSkippable($data, $offset)) {
			$length = $available < 8 ? 8 : 8 + unpack('V', $data, $offset + 4)[1];
			return $length <= $available ? $length : 0;
		}
		if ($available < 5 || substr_compare($data, self::FRAME_MAGIC, $offset, 4) !== 0) {
			return 0;
		}
		$descriptor = ord($data[$offset + 4]);
		$singleSegment = ($descriptor >> 5) & 1;
		$length = 5 + (1 - $singleSegment)                    // the magic, the descriptor, and the window descriptor
			+ [0, 1, 2, 4][$descriptor & 3]                   // the dictionary ID
			+ [$singleSegment, 2, 4, 8][$descriptor >> 6];    // the content size
		do {
			if ($length + 3 > $available) {
				return 0;
			}
			$header = unpack('V', substr($data, $offset + $length, 3) . "\0")[1];
			$isRepeated = (($header >> 1) & 3) === 1;         // the block holds the one byte it repeats
			$length += 3 + ($isRepeated ? 1 : $header >> 3);
		} while (($header & 1) === 0);
		$length += 4 * (($descriptor >> 2) & 1);              // the checksum
		return $length <= $available ? $length : 0;
	}

	/**
	 * Indicates whether a skippable frame, which holds no compressed data, starts at an offset.
	 * @param string $data The zstd bytes.
	 * @param int $offset The offset of the frame.
	 * @return bool Whether the bytes at the offset start a skippable frame.
	 */
	private static function isSkippable(string $data, int $offset): bool
	{
		return preg_match(self::SKIPPABLE_PATTERN, $data, $match, 0, $offset) === 1;
	}
}
