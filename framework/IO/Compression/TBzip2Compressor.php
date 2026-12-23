<?php

/**
 * TBzip2Compressor class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Compression;

/**
 * TBzip2Compressor class.
 *
 * Wraps PHP's {@see https://www.php.net/bzcompress bzcompress} and its `bzip2.decompress`
 * stream filter for the bzip2 format: a Burrows-Wheeler codec that compresses more tightly
 * than DEFLATE on many inputs at a higher CPU cost.  This is the format of a `.bz2` file.
 * The bzip2 functions live in the optional `bz2` extension, so {@see isAvailable()} reports
 * whether the codec can run before it is used.
 *
 * The compression level is a bzip2 block size of 1..9 (each step is 100 KB of working
 * memory); -1 selects the library default.
 *
 * Decompression accepts one or more whole streams.  Concatenated streams, as written by
 * parallel bzip2 tools, decode to their concatenated data.  Empty input, a stream cut off at
 * any point, and any byte after the last stream are rejected.  PHP's `bzdecompress` is laxer:
 * it decodes the first stream only, ignores the data after it, and returns the blocks decoded
 * so far for a stream cut off after a block.
 *
 * bzip2 decodes a block at a time, and a block of repeated bytes holds up to about 46 MiB.
 * Under a maximum length passed to {@see decompress()}, decoding stops after the block that
 * passes the maximum.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TBzip2Compressor extends TBuiltinCompressor
{
	/** The wire-format name. */
	public const NAME = 'bzip2';

	/** The backing PHP extension. */
	protected const EXTENSION = 'bz2';

	/** The bzip2 block size used when no explicit level is given. */
	public const DEFAULT_BLOCK_SIZE = 4;

	/** The libbzip2 error number for corrupt data (`BZ_DATA_ERROR`). */
	private const BZ_DATA_ERROR = -4;

	/** The libbzip2 error number for data that ends before its stream does (`BZ_UNEXPECTED_EOF`). */
	public const BZ_UNEXPECTED_EOF = -7;

	/** The compressed bytes decoded per step, fewer than the smallest block takes. */
	private const DECODE_STEP = 16;

	/**
	 * The pattern of the end-of-stream marker, `17 72 45 38 50 90`, at each of its eight bit
	 * alignments.  An alternative holds the bytes the marker fills whole.
	 */
	private const END_MARKER_PATTERN = '/\x17\x72\x45\x38\x50\x90|\xb9\x22\x9c\x28\x48|\xdc\x91\x4e\x14\x24|\xee\x48\xa7\x0a\x12'
		. '|\x77\x24\x53\x85\x09|\xbb\x92\x29\xc2\x84|\x5d\xc9\x14\xe1\x42|\x2e\xe4\x8a\x70\xa1/';

	/** The bytes from a match of {@see END_MARKER_PATTERN} within which its stream ends: the marker, a CRC-32, and padding. */
	private const END_LENGTH = 12;

	/** A bzip2 stream of one byte, which decodes only where a stream may start. */
	private const PROBE_STREAM = "BZh1\x31\x41\x59\x26\x53\x59\x9e\x7d\x96\x9d\x00\x00\x00\x40\x00\x00\x10\x20\x00\x21\x18\x46\x82\xee\x48\xa7\x0a\x12\x13\xcf\xb2\xd3\xa0";

	/**
	 * Compresses with bzcompress.
	 * @param string $data The raw bytes.
	 * @param int $level The bzip2 block size 1..9, or -1 for {@see DEFAULT_BLOCK_SIZE}.
	 * @return int|string The bzip2 bytes, or a bzip2 error number on failure.
	 */
	protected static function encode(string $data, int $level): string|int
	{
		$blockSize = ($level < 1 || $level > 9) ? self::DEFAULT_BLOCK_SIZE : $level;
		return bzcompress($data, $blockSize);
	}

	/**
	 * Decompresses each stream in turn through the `bzip2.decompress` stream filter.  The
	 * filter does not report whether the last stream ended, so {@see PROBE_STREAM} follows
	 * the data: it decodes to its one byte only when the data ends where a stream does.
	 * @param string $data The bzip2 bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @throws \Prado\Exceptions\TIOException When the output passes $maxLength.
	 * @return int|string The raw bytes, or a bzip2 error number when a stream is corrupt or
	 *   incomplete or other data follows the last stream.
	 */
	protected static function decode(string $data, int $maxLength): string|int
	{
		if ($data === '') {
			return self::BZ_UNEXPECTED_EOF;
		}
		$output = fopen('php://memory', 'w+b');
		try {
			stream_filter_append($output, 'bzip2.decompress', STREAM_FILTER_WRITE, ['concatenated' => true]);
			foreach (self::decodeSteps($data) as $step) {
				if (@fwrite($output, $step) === false) {
					return self::BZ_DATA_ERROR;
				}
				static::assertMaxLength(ftell($output), $maxLength);
			}
			$length = ftell($output);
			if (@fwrite($output, self::PROBE_STREAM) === false || ftell($output) !== $length + 1) {
				return self::BZ_UNEXPECTED_EOF;
			}
			return stream_get_contents($output, $length, 0);
		} finally {
			fclose($output);
		}
	}

	/**
	 * Splits bzip2 data into the writes that decode it.  When a stream ends without output,
	 * the `bzip2.decompress` filter discards the rest of that write.  The bytes where a
	 * stream may end are therefore written one at a time, and the others in steps of
	 * {@see DECODE_STEP}.
	 * @param string $data The bzip2 bytes.
	 * @return \Generator<string> The consecutive parts of the data.
	 */
	private static function decodeSteps(string $data): \Generator
	{
		$offset = 0;
		$length = strlen($data);
		while ($offset < $length) {
			$marker = preg_match(self::END_MARKER_PATTERN, $data, $match, PREG_OFFSET_CAPTURE, $offset) ? $match[0][1] : $length;
			for (; $offset < $marker; $offset += $size) {
				$size = min(self::DECODE_STEP, $marker - $offset);
				yield substr($data, $offset, $size);
			}
			for ($end = min($length, $marker + self::END_LENGTH); $offset < $end; $offset++) {
				yield $data[$offset];
			}
		}
	}
}
