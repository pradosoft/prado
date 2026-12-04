<?php

/**
 * ICompressor interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Compression;

/**
 * ICompressor interface.
 *
 * A whole-string compression codec: {@see compress()} encodes a byte string and
 * {@see decompress()} restores it.  Implementing it lets a caller select a compression
 * codec without binding to one algorithm, whether hand-written (LZW, run-length) or an
 * extension-gated wrapper (zstd, brotli).  An implementation may accept additional
 * optional parameters (a compression level, a format-specific setting) after the data.
 *
 * A codec that transforms incrementally, without holding the whole string, extends
 * {@see \Prado\IO\Filter\TStreamCodecFilter} instead; the two are companion forms of the
 * same algorithm, one whole-string and one streaming.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
interface ICompressor
{
	/**
	 * Compresses a byte string.
	 * @param string $data The raw bytes.
	 * @return string The encoded bytes.
	 */
	public static function compress(string $data): string;

	/**
	 * Decompresses a byte string produced by {@see compress()}.  A positive $maxLength
	 * bounds the result: data that decodes to more throws {@see \Prado\Exceptions\TIOException},
	 * so data from an untrusted source cannot expand without limit.  An implementation
	 * that decodes incrementally stops once the output passes the maximum.
	 * @param string $data The encoded bytes.
	 * @param int $maxLength The largest decoded length in bytes, or 0 or less for no limit.
	 * @throws \Prado\Exceptions\TIOException When the decoded data is longer than $maxLength.
	 * @return string The decoded bytes.
	 */
	public static function decompress(string $data, int $maxLength = 0): string;
}
