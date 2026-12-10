<?php

/**
 * TTestCompressionBomb class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\IO;

/**
 * TTestCompressionBomb builds small, valid DEFLATE streams that expand to many MiB of
 * zeros, without compressing that many bytes.  A full-flushed DEFLATE block of 1 MiB of
 * zeros is about 1 KiB and is the same every time, so the stream repeats it.
 */
class TTestCompressionBomb
{
	/** One mebibyte. */
	public const MIB = 1048576;

	/**
	 * Returns the size, in MiB, of a bomb that expands past the memory limit of this run.
	 * @param int $margin the MiB to add past the limit.
	 * @return int the MiB to expand to.
	 */
	public static function pastMemoryLimit(int $margin = 64): int
	{
		$limit = ini_get('memory_limit');
		$bytes = ($limit === false || (int) $limit <= 0) ? 1024 * self::MIB : self::toBytes($limit);
		return intdiv($bytes, self::MIB) + $margin;
	}

	/**
	 * Returns a raw DEFLATE stream (RFC 1951) of $mebibytes MiB of zeros.
	 * @param int $mebibytes the decompressed size in MiB.
	 * @return string the raw DEFLATE bytes.
	 */
	public static function deflate(int $mebibytes): string
	{
		$context = deflate_init(ZLIB_ENCODING_RAW, ['level' => 9]);
		$zeros = str_repeat("\0", self::MIB);
		$first = deflate_add($context, $zeros, ZLIB_FULL_FLUSH);
		$block = deflate_add($context, $zeros, ZLIB_FULL_FLUSH);
		return $first . str_repeat($block, $mebibytes - 1) . "\x03\x00";   // a final empty fixed-Huffman block ends the stream
	}

	/**
	 * Returns a zlib stream (RFC 1950) of $mebibytes MiB of zeros, with its Adler-32.
	 * @param int $mebibytes the decompressed size in MiB.
	 * @return string the zlib bytes.
	 */
	public static function zlib(int $mebibytes): string
	{
		$b = ($mebibytes * self::MIB) % 65521;   // Adler-32 of zeros: A stays 1, B adds 1 per byte
		return "\x78\xda" . self::deflate($mebibytes) . pack('N', ($b << 16) | 1);
	}

	/**
	 * Returns a gzip member (RFC 1952) of $mebibytes MiB of zeros, with its CRC-32 and size.
	 * @param int $mebibytes the decompressed size in MiB.
	 * @return string the gzip bytes.
	 */
	public static function gzip(int $mebibytes): string
	{
		$crc = hash_init('crc32b');
		$zeros = str_repeat("\0", self::MIB);
		for ($i = 0; $i < $mebibytes; $i++) {
			hash_update($crc, $zeros);
		}
		$header = "\x1f\x8b\x08\x00\x00\x00\x00\x00\x02\x03";
		return $header . self::deflate($mebibytes) . strrev(hash_final($crc, true)) . pack('V', ($mebibytes * self::MIB) & 0xFFFFFFFF);
	}

	/**
	 * Converts a `memory_limit` value such as `128M` or `1G` to bytes.
	 * @param string $value the ini value.
	 * @return int the bytes.
	 */
	private static function toBytes(string $value): int
	{
		$value = trim($value);
		$number = (int) $value;
		return match (strtoupper(substr($value, -1))) {
			'G' => $number * 1024 * self::MIB,
			'M' => $number * self::MIB,
			'K' => $number * 1024,
			default => $number,
		};
	}
}
