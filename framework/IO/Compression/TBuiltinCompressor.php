<?php

/**
 * TBuiltinCompressor class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Compression;

use Prado\Exceptions\TIOException;

/**
 * TBuiltinCompressor class.
 *
 * The shared base for the {@see ICompressor} codecs that wrap PHP's native compression
 * functions, so the framework exposes the standard formats without reimplementing them.
 * A subclass names its required extension through {@see EXTENSION} and provides the two
 * native calls through {@see encode()} and {@see decode()}; this base adds the availability
 * guard, the compression-level parameter, and uniform {@see TIOException} failure reporting.
 *
 * A native call reports failure by returning a non-string (`false` for the zlib functions,
 * an integer error code for the bzip2 functions), so both surface as a thrown exception
 * rather than a silent wrong value.  The concrete codecs are {@see TGzipCompressor},
 * {@see TZlibCompressor}, {@see TDeflateCompressor}, {@see TBzip2Compressor},
 * {@see TZstdCompressor}, and {@see TBrotliCompressor}.
 *
 * {@see decompress()} takes a maximum output length, so data from an untrusted source
 * cannot expand past it.  A result longer than the maximum throws {@see TIOException}.
 * How far a codec decodes before it stops:
 *
 * | Codec | Decoding under a maximum | Memory held past the maximum |
 * |-------|--------------------------|------------------------------|
 * | gzip, zlib, deflate | {@see inflate()} in steps of {@see INFLATE_STEP} input bytes | one step, at most about 4 MiB |
 * | zstd, br | {@see measure()} counts the output in small steps, then decodes once | one step, discarded |
 * | bzip2 | a block at a time | one block, at most about 46 MiB |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
abstract class TBuiltinCompressor implements ICompressor
{
	/** The wire-format name of the codec, for diagnostics and content negotiation. */
	public const NAME = '';

	/** The PHP extension the codec requires, or '' when it is part of the PHP core. */
	protected const EXTENSION = '';

	/**
	 * The compressed bytes {@see inflate()} decodes per step.  DEFLATE expands at most
	 * 1032 to 1, so one step yields at most about 4 MiB.
	 */
	protected const INFLATE_STEP = 4096;

	/**
	 * Returns whether the codec's backing extension is loaded in this PHP installation.
	 * @return bool Whether the codec can run.
	 */
	public static function isAvailable(): bool
	{
		return static::EXTENSION === '' || extension_loaded(static::EXTENSION);
	}

	/**
	 * Compresses a byte string with the native codec.
	 * @param string $data The raw bytes.
	 * @param int $level The compression level, or -1 for the codec's default.
	 * @throws TIOException When the backing extension is absent or the native call fails.
	 * @return string The compressed bytes.
	 */
	public static function compress(string $data, int $level = -1): string
	{
		static::assertAvailable();
		$result = static::encode($data, $level);
		if (!is_string($result)) {
			throw new TIOException('builtincompressor_compress_failed', static::NAME);
		}
		return $result;
	}

	/**
	 * Decompresses a byte string produced by {@see compress()}.
	 * @param string $data The compressed bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 or less for no limit.
	 * @throws TIOException When the backing extension is absent, the data is corrupt, or it
	 *   decompresses to more than $maxLength bytes.
	 * @return string The decompressed bytes.
	 */
	public static function decompress(string $data, int $maxLength = 0): string
	{
		static::assertAvailable();
		$maxLength = max(0, $maxLength);
		$result = static::decode($data, $maxLength);
		if (!is_string($result)) {
			throw new TIOException('builtincompressor_decompress_failed', static::NAME);
		}
		static::assertMaxLength(strlen($result), $maxLength);
		return $result;
	}

	/**
	 * Asserts a decompressed length is within the maximum.
	 * @param int $length The bytes decompressed so far.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @throws TIOException When the length is over the maximum.
	 */
	protected static function assertMaxLength(int $length, int $maxLength): void
	{
		if ($maxLength > 0 && $length > $maxLength) {
			throw new TIOException('compression_output_too_large', static::NAME, $maxLength);
		}
	}

	/**
	 * Inflates zlib-format data in steps of {@see INFLATE_STEP} input bytes, checking the
	 * output against the maximum after each step.  A stream must reach its end.  The bytes
	 * after the end are ignored, or, when $concatenated, decoded as further streams that
	 * must each reach their end.
	 * @param string $data The compressed bytes.
	 * @param int $encoding The `ZLIB_ENCODING_*` format of the data.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @param bool $concatenated Whether the data is a sequence of streams, as gzip members are.
	 * @throws TIOException When the output passes $maxLength.
	 * @return false|string The decompressed bytes, or false when a stream is corrupt or incomplete.
	 */
	protected static function inflate(string $data, int $encoding, int $maxLength, bool $concatenated = false): string|false
	{
		$length = strlen($data);
		$result = '';
		$offset = 0;
		do {
			$start = $offset;
			$context = inflate_init($encoding);
			do {
				$chunk = substr($data, $offset, static::INFLATE_STEP);
				$offset += strlen($chunk);
				$output = @inflate_add($context, $chunk, $offset < $length ? ZLIB_SYNC_FLUSH : ZLIB_FINISH);
				if ($output === false) {
					return false;
				}
				$result .= $output;
				static::assertMaxLength(strlen($result), $maxLength);
				$ended = inflate_get_status($context) === ZLIB_STREAM_END;
			} while (!$ended && $offset < $length);
			if (!$ended) {
				return false;
			}
			$offset = $start + inflate_get_read_len($context);
		} while ($concatenated && $offset < $length);
		return $result;
	}

	/**
	 * Decodes data incrementally to count its output against the maximum, discarding the
	 * output.  A codec whose whole-string decoder has no length limit calls this first, so
	 * the whole-string decode runs only on data that fits.
	 * @param string $data The compressed bytes.
	 * @param int $maxLength The largest decompressed length in bytes.
	 * @param int $step The compressed bytes decoded per step.
	 * @param \Closure $add Decodes the next step: `fn (string $chunk): string|false`.
	 * @param int $total The bytes already decoded, which count against the maximum.
	 * @throws TIOException When the output passes $maxLength.
	 * @return bool Whether the incremental decoder accepted the data.
	 */
	protected static function measure(string $data, int $maxLength, int $step, \Closure $add, int $total = 0): bool
	{
		for ($offset = 0, $length = strlen($data); $offset < $length; $offset += $step) {
			$output = $add(substr($data, $offset, $step));
			if ($output === false) {
				return false;
			}
			$total += strlen($output);
			static::assertMaxLength($total, $maxLength);
		}
		return true;
	}

	/**
	 * Asserts the backing extension is loaded before a native call.
	 * @throws TIOException When the extension is absent.
	 */
	protected static function assertAvailable(): void
	{
		if (!static::isAvailable()) {
			throw new TIOException('builtincompressor_extension_required', static::NAME, static::EXTENSION);
		}
	}

	/**
	 * Runs the native compression call.
	 * @param string $data The raw bytes.
	 * @param int $level The compression level, or -1 for the codec's default.
	 * @return false|int|string The compressed bytes, or a non-string on failure.
	 */
	abstract protected static function encode(string $data, int $level): string|int|false;

	/**
	 * Runs the native decompression call.  A codec that decodes incrementally throws once
	 * the output passes $maxLength; {@see decompress()} checks the length of any result.
	 * @param string $data The compressed bytes.
	 * @param int $maxLength The largest decompressed length in bytes, or 0 for no limit.
	 * @throws TIOException When the output passes $maxLength.
	 * @return false|int|string The decompressed bytes, or a non-string on failure.
	 */
	abstract protected static function decode(string $data, int $maxLength): string|int|false;
}
