<?php

namespace Prado\Test\Unit\IO\Compression;

use Prado\Exceptions\TIOException;
use Prado\IO\Compression\ICompressor;
use Prado\IO\Compression\TBrotliCompressor;
use Prado\IO\Compression\TBuiltinCompressor;
use Prado\IO\Compression\TBzip2Compressor;
use Prado\IO\Compression\TDeflateCompressor;
use Prado\IO\Compression\TGzipCompressor;
use Prado\IO\Compression\TZlibCompressor;
use Prado\IO\Compression\TZstdCompressor;
use Prado\IO\Stream\TInflateStream;
use Prado\IO\TStream;
use Prado\Test\Unit\Harness\IO\TTestCompressionBomb;

/** A core codec (no extension) whose native calls fail, for the base class's failure reporting. */
class FailingCoreCompressor extends TBuiltinCompressor
{
	public const NAME = 'failing';

	protected static function encode(string $data, int $level): string|int|false
	{
		return false;
	}

	protected static function decode(string $data, int $maxLength): string|int|false
	{
		return -1;
	}
}

/** A codec whose backing extension is never loaded. */
class MissingExtensionCompressor extends FailingCoreCompressor
{
	public const NAME = 'missing';

	protected const EXTENSION = 'prado_no_such_extension';
}

class TBuiltinCompressorTest extends \PHPUnit\Framework\TestCase
{
	/** @return array<string, array{0: class-string<TBuiltinCompressor>, 1: string, 2: ?int}> */
	public static function codecProvider(): array
	{
		return [
			//                            class                    NAME       ZLIB_ENCODING for cross-check
			'gzip' => [TGzipCompressor::class, 'gzip', ZLIB_ENCODING_GZIP],
			'zlib' => [TZlibCompressor::class, 'zlib', ZLIB_ENCODING_DEFLATE],
			'deflate' => [TDeflateCompressor::class, 'deflate', ZLIB_ENCODING_RAW],
			'bzip2' => [TBzip2Compressor::class, 'bzip2', null],
			'zstd' => [TZstdCompressor::class, 'zstd', null],
			'brotli' => [TBrotliCompressor::class, 'br', null],
		];
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testImplementsTheCompressorContract(string $codec): void
	{
		self::assertContains(ICompressor::class, class_implements($codec));
		self::assertInstanceOf(TBuiltinCompressor::class, (new \ReflectionClass($codec))->newInstanceWithoutConstructor());
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 */
	public function testNameIsExposed(string $codec, string $name): void
	{
		self::assertSame($name, $codec::NAME);
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 */
	public function testRoundTrip(string $codec, string $name): void
	{
		$this->skipIfUnavailable($codec);
		foreach (['', 'A', 'PRADO framework', str_repeat('abcABC123 ', 5000), random_bytes(4096)] as $data) {
			$packed = $codec::compress($data);
			self::assertSame($data, $codec::decompress($packed), "{$name} round-trip of " . strlen($data) . ' bytes');
		}
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testCompressesRepetitiveData(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		$data = str_repeat('PRADO', 4000);
		self::assertLessThan(strlen($data), strlen($codec::compress($data)), 'A repetitive payload shrinks.');
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testLevelIsHonored(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		$data = str_repeat('the quick brown fox jumps ', 2000) . random_bytes(1000);
		$low = $codec::compress($data, 1);
		$high = $codec::compress($data, 9);
		self::assertSame($data, $codec::decompress($low), 'Level 1 round-trips.');
		self::assertSame($data, $codec::decompress($high), 'Level 9 round-trips.');
		self::assertLessThanOrEqual(strlen($low), strlen($high), 'The maximum level is no larger than the minimum.');
	}

	/**
	 * An out-of-range level falls back to the codec's default rather than leaking a raw
	 * ValueError from the native call, so every codec upholds the same contract.
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testOutOfRangeLevelFallsBackToTheDefault(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		$data = str_repeat('level guard ', 500);
		foreach ([-99, 99] as $level) {
			$packed = $codec::compress($data, $level);   // must not throw a ValueError
			self::assertSame($data, $codec::decompress($packed), "An out-of-range level ({$level}) still round-trips.");
		}
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 */
	public function testCorruptDataThrows(string $codec, string $name): void
	{
		$this->skipIfUnavailable($codec);
		$this->expectException(TIOException::class);
		$codec::decompress('not ' . $name . ' compressed data at all');
	}

	/**
	 * The whole-string zlib codecs must produce bytes the streaming inflater decodes, since
	 * they are two forms of the same algorithm.  bzip2 has no ZLIB encoding and is skipped.
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 * @param ?int $encoding
	 */
	public function testInteroperatesWithTheStreamingInflater(string $codec, string $name, ?int $encoding): void
	{
		if ($encoding === null) {
			self::markTestSkipped('bzip2 has no zlib streaming counterpart.');
		}
		$data = str_repeat('interop payload ', 1000);
		$packed = $codec::compress($data);
		$inflated = (new TInflateStream(TStream::fromString($packed), $encoding))->getContents();
		self::assertSame($data, $inflated, "{$name} output is readable by TInflateStream.");
	}

	public function testAvailabilityReflectsTheExtension(): void
	{
		self::assertSame(extension_loaded('zlib'), TGzipCompressor::isAvailable());
		self::assertSame(extension_loaded('zlib'), TDeflateCompressor::isAvailable());
		self::assertSame(extension_loaded('zlib'), TZlibCompressor::isAvailable());
		self::assertSame(extension_loaded('bz2'), TBzip2Compressor::isAvailable());
		self::assertSame(extension_loaded('zstd'), TZstdCompressor::isAvailable());
		self::assertSame(extension_loaded('brotli'), TBrotliCompressor::isAvailable());
	}

	/**
	 * An absent extension makes the codec throw at use rather than fatal on an undefined
	 * function, so a deployment without zstd/brotli degrades cleanly.
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testUnavailableCodecThrowsExtensionRequired(string $codec): void
	{
		if ($codec::isAvailable()) {
			self::markTestSkipped($codec::NAME . ' is available; the unavailable path cannot be exercised here.');
		}
		$this->expectException(TIOException::class);
		$codec::compress('data');
	}

	public function testGzipOutputIsAStandardGzipStream(): void
	{
		$this->skipIfUnavailable(TGzipCompressor::class);
		$packed = TGzipCompressor::compress('gzip magic check');
		self::assertSame("\x1f\x8b", substr($packed, 0, 2), 'A gzip stream starts with the 1f 8b magic.');
		self::assertSame('gzip magic check', gzdecode($packed), 'A stock gzdecode reads it.');
	}

	public function testGzipRejectsTrailingData(): void
	{
		$this->skipIfUnavailable(TGzipCompressor::class);
		$packed = TGzipCompressor::compress('hello');
		foreach (['JUNK', "\0\0\0\0"] as $trailer) {
			try {
				TGzipCompressor::decompress($packed . $trailer);
				self::fail('Data after the last gzip member is rejected, as gzip -d does.');
			} catch (TIOException $e) {
				self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
			}
		}
	}

	public function testGzipRejectsATruncatedTrailer(): void
	{
		$this->skipIfUnavailable(TGzipCompressor::class);
		$packed = TGzipCompressor::compress('hello');
		foreach ([1, 4, 8] as $cut) {
			try {
				TGzipCompressor::decompress(substr($packed, 0, -$cut));
				self::fail("A member missing {$cut} trailer bytes is rejected.");
			} catch (TIOException $e) {
				self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
			}
		}
	}

	public function testGzipDecodesEveryMember(): void
	{
		$this->skipIfUnavailable(TGzipCompressor::class);
		$packed = TGzipCompressor::compress('hello') . TGzipCompressor::compress('') . TGzipCompressor::compress(' world');
		self::assertSame('hello world', TGzipCompressor::decompress($packed), 'Concatenated members decode to the concatenated data, as gzip -d does.');
	}

	public function testBzip2RejectsEmptyInput(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$this->expectException(TIOException::class);
		TBzip2Compressor::decompress('');
	}

	public function testBzip2RejectsAStreamTruncatedBeforeItsFirstBlock(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$packed = TBzip2Compressor::compress('hello');
		foreach ([11, 20, strlen($packed) - 4, strlen($packed) - 1] as $cut) {
			try {
				TBzip2Compressor::decompress(substr($packed, 0, -$cut));
				self::fail("A stream missing {$cut} bytes, which decodes to nothing, is rejected.");
			} catch (TIOException $e) {
				self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
			}
		}
	}

	/**
	 * Every cut is rejected, whether the bytes end there or a complete stream follows.
	 */
	public function testBzip2RejectsAStreamTruncatedAnywhere(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$empty = bzcompress('', 1);
		$hello = bzcompress('hello', 1);
		$blocks = bzcompress(random_bytes(120000), 1);
		foreach (['empty' => $empty, 'one block' => $hello, 'two blocks' => $blocks] as $name => $packed) {
			for ($cut = 1; $cut < strlen($packed); $cut += $cut < 40 ? 1 : 1999) {
				$truncated = substr($packed, 0, -$cut);
				$this->assertBzip2Rejects($truncated, "The {$name} stream missing {$cut} bytes is rejected.");
				$this->assertBzip2Rejects($truncated . $empty, "The {$name} stream missing {$cut} bytes is rejected before an empty stream.");
				$this->assertBzip2Rejects($truncated . $hello, "The {$name} stream missing {$cut} bytes is rejected before another stream.");
				$this->assertBzip2Rejects($hello . $truncated, "The {$name} stream missing {$cut} bytes is rejected after another stream.");
			}
		}
	}

	/**
	 * Concatenated streams decode to the concatenated data, as bzip2 -d does.  An empty
	 * stream at any position adds nothing and hides nothing after it.
	 */
	public function testBzip2DecodesEveryStream(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$blocks = random_bytes(120000);
		$sequences = [
			['hello', ' world'],
			['', 'hello'],
			['hello', ''],
			['', '', 'hello', '', ' world', ''],
			['', ''],
			[$blocks, 'middle', $blocks],
			range('a', 'z'),
		];
		foreach ($sequences as $i => $parts) {
			$packed = implode('', array_map(fn (string $part): string => bzcompress($part, 1), $parts));
			self::assertSame(implode('', $parts), TBzip2Compressor::decompress($packed), "Sequence {$i} decodes whole.");
		}
	}

	/**
	 * Every bit alignment of the end-of-stream marker ends a stream.
	 */
	public function testBzip2DecodesAcrossEveryEndAlignment(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$expected = '';
		$packed = '';
		for ($i = 0; $i < 200; $i++) {
			$part = random_bytes(1 + $i);
			$expected .= $part;
			$packed .= bzcompress($part, 1) . bzcompress('', 1);
		}
		self::assertSame($expected, TBzip2Compressor::decompress($packed));
	}

	public function testBzip2RejectsTrailingData(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		foreach (['', 'hello', random_bytes(120000)] as $data) {
			$packed = bzcompress($data, 1);
			foreach (['J', 'JUNK', "\0", "\0\0\0\0", 'B', 'BZh', 'BZh1', str_repeat('JUNK', 100)] as $trailer) {
				$this->assertBzip2Rejects($packed . $trailer, 'The bytes ' . bin2hex($trailer) . ' after a stream of ' . strlen($data) . ' bytes are rejected.');
			}
		}
	}

	public function testBzip2RejectsACorruptHeaderOrChecksum(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$packed = bzcompress('hello', 1);
		$end = strlen($packed) - 2;
		foreach ([...range(0, 13), $end - 2, $end - 1, $end] as $i) {   // the header, block marker, and block CRC; the stream CRC
			$corrupt = $packed;
			$corrupt[$i] = chr(ord($corrupt[$i]) ^ 0x80);
			$this->assertBzip2Rejects($corrupt, "A flipped bit in byte {$i} is rejected.");
		}
	}

	public function testBzip2DecodesTheEmptyStream(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		foreach ([-1, 1, 9] as $level) {
			self::assertSame('', TBzip2Compressor::decompress(TBzip2Compressor::compress('', $level)), "The empty stream at level {$level} decodes to nothing.");
		}
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 */
	public function testMaxLengthAcceptsDataUpToIt(string $codec, string $name): void
	{
		$this->skipIfUnavailable($codec);
		$data = str_repeat('bounded payload ', 2000) . random_bytes(6000);
		$packed = $codec::compress($data);
		self::assertSame($data, $codec::decompress($packed, strlen($data)), "{$name} decodes data exactly as long as the maximum.");
		self::assertSame($data, $codec::decompress($packed, 0), "{$name} has no limit at 0.");
		self::assertSame($data, $codec::decompress($packed, -1), "{$name} has no limit below 0.");
	}

	/**
	 * @dataProvider codecProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $name
	 */
	public function testMaxLengthRejectsLongerData(string $codec, string $name): void
	{
		$this->skipIfUnavailable($codec);
		$data = str_repeat('bounded payload ', 2000) . random_bytes(6000);
		try {
			$codec::decompress($codec::compress($data), strlen($data) - 1);
			self::fail("{$name} rejects data one byte longer than the maximum.");
		} catch (TIOException $e) {
			self::assertSame('compression_output_too_large', $e->getErrorCode());
		}
	}

	/** @return array<string, array{0: class-string<TBuiltinCompressor>, 1: \Closure(int): string}> */
	public static function bombProvider(): array
	{
		return [
			'gzip' => [TGzipCompressor::class, fn (int $mib) => TTestCompressionBomb::gzip($mib)],
			'zlib' => [TZlibCompressor::class, fn (int $mib) => TTestCompressionBomb::zlib($mib)],
			'deflate' => [TDeflateCompressor::class, fn (int $mib) => TTestCompressionBomb::deflate($mib)],
			'zstd' => [TZstdCompressor::class, fn (int $mib) => zstd_compress(str_repeat("\0", $mib * TTestCompressionBomb::MIB), 1)],
			'brotli' => [TBrotliCompressor::class, fn (int $mib) => brotli_compress(str_repeat("\0", $mib * TTestCompressionBomb::MIB), 1)],
		];
	}

	/**
	 * A small input that expands to 256 MiB stops at the maximum: the codec decodes
	 * incrementally and holds little past it.
	 * @dataProvider bombProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param \Closure(int): string $bomb
	 */
	public function testMaxLengthStopsABombEarly(string $codec, \Closure $bomb): void
	{
		$this->skipIfUnavailable($codec);
		$packed = $bomb(256);
		self::assertLessThan(300000, strlen($packed), 'The bomb is small.');
		memory_reset_peak_usage();
		$before = memory_get_usage();
		try {
			$codec::decompress($packed, TTestCompressionBomb::MIB);
			self::fail('The bomb is rejected.');
		} catch (TIOException $e) {
			self::assertSame('compression_output_too_large', $e->getErrorCode());
		}
		self::assertLessThan(48 * TTestCompressionBomb::MIB, memory_get_peak_usage() - $before, 'Decoding stops near the maximum.');
	}

	/**
	 * A block of zeros decodes to about 46 MiB, so decoding stops within one block of the maximum.
	 */
	public function testBzip2MaxLengthStopsABombAfterABlock(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$packed = bzcompress(str_repeat("\0", 128 * TTestCompressionBomb::MIB), 9);
		self::assertLessThan(1000, strlen($packed), 'The bomb is small.');
		memory_reset_peak_usage();
		$before = memory_get_usage();
		try {
			TBzip2Compressor::decompress($packed, TTestCompressionBomb::MIB);
			self::fail('The bomb is rejected.');
		} catch (TIOException $e) {
			self::assertSame('compression_output_too_large', $e->getErrorCode());
		}
		self::assertLessThan(96 * TTestCompressionBomb::MIB, memory_get_peak_usage() - $before, 'Decoding stops after one block.');
	}

	public function testBzip2MaxLengthCountsEveryStream(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$packed = TBzip2Compressor::compress('hello') . TBzip2Compressor::compress(' world');
		self::assertSame('hello world', TBzip2Compressor::decompress($packed, 11));
		try {
			TBzip2Compressor::decompress($packed, 10);
			self::fail('The streams together are longer than the maximum.');
		} catch (TIOException $e) {
			self::assertSame('compression_output_too_large', $e->getErrorCode());
		}
	}

	/**
	 * The zlib codecs decode in steps of 4096 input bytes; data spanning many steps, and
	 * gzip members that end inside a step, decode whole.
	 */
	public function testInflateSpansManySteps(): void
	{
		$this->skipIfUnavailable(TZlibCompressor::class);
		$data = random_bytes(20000);
		self::assertSame($data, TZlibCompressor::decompress(TZlibCompressor::compress($data), strlen($data)));
		self::assertSame($data, TDeflateCompressor::decompress(TDeflateCompressor::compress($data), strlen($data)));
		$members = TGzipCompressor::compress($data) . TGzipCompressor::compress('middle') . TGzipCompressor::compress($data);
		self::assertSame($data . 'middle' . $data, TGzipCompressor::decompress($members, 40006));
	}

	public function testZlibIgnoresBytesAfterTheStream(): void
	{
		$this->skipIfUnavailable(TZlibCompressor::class);
		self::assertSame('hello', TZlibCompressor::decompress(TZlibCompressor::compress('hello') . 'trailing'), 'gzuncompress ignores them too.');
		self::assertSame('hello', TDeflateCompressor::decompress(TDeflateCompressor::compress('hello') . 'trailing'), 'gzinflate ignores them too.');
	}

	/**
	 * @return array<string, array{0: class-string<TBuiltinCompressor>}>
	 */
	public static function zlibFamilyProvider(): array
	{
		return [
			'gzip' => [TGzipCompressor::class],
			'zlib' => [TZlibCompressor::class],
			'deflate' => [TDeflateCompressor::class],
		];
	}

	/**
	 * A stream cut off before its end is rejected, raw DEFLATE included.
	 * @dataProvider zlibFamilyProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testInflateRejectsATruncatedStream(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		foreach (['hello', random_bytes(9000)] as $data) {
			$packed = $codec::compress($data);
			try {
				$codec::decompress(substr($packed, 0, -1));
				self::fail('A stream missing its last byte is rejected.');
			} catch (TIOException $e) {
				self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
			}
		}
	}

	/**
	 * Under a maximum, zstd and brotli first decode incrementally; data that decoder
	 * rejects is rejected without the whole-string decode.
	 * @return array<string, array{0: class-string<TBuiltinCompressor>}>
	 */
	public static function measuredProvider(): array
	{
		return [
			'zstd' => [TZstdCompressor::class],
			'brotli' => [TBrotliCompressor::class],
		];
	}

	/**
	 * @dataProvider measuredProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testMeasureRejectsCorruptData(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		try {
			$codec::decompress('not compressed data at all', 1000);
			self::fail('Corrupt data is rejected under a maximum.');
		} catch (TIOException $e) {
			self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
		}
	}

	public function testACodecWithoutAnExtensionIsAvailable(): void
	{
		self::assertTrue(FailingCoreCompressor::isAvailable(), 'An empty EXTENSION is part of the PHP core.');
	}

	public function testAFailedNativeCompressThrows(): void
	{
		try {
			FailingCoreCompressor::compress('data');
			self::fail('A native call returning false throws.');
		} catch (TIOException $e) {
			self::assertSame('builtincompressor_compress_failed', $e->getErrorCode());
		}
	}

	public function testAFailedNativeDecompressThrows(): void
	{
		try {
			FailingCoreCompressor::decompress('data');
			self::fail('A native call returning an error number throws.');
		} catch (TIOException $e) {
			self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
		}
	}

	public function testAMissingExtensionThrowsBeforeTheNativeCall(): void
	{
		self::assertFalse(MissingExtensionCompressor::isAvailable());
		foreach (['compress', 'decompress'] as $method) {
			try {
				MissingExtensionCompressor::$method('data');
				self::fail("{$method} throws without the extension.");
			} catch (TIOException $e) {
				self::assertSame('builtincompressor_extension_required', $e->getErrorCode());
			}
		}
	}

	/** @return array<string, array{0: int}> The maximum lengths to decode under: none, and one the data fits. */
	public static function zstdMaximumProvider(): array
	{
		return ['no maximum' => [0], 'a maximum' => [TTestCompressionBomb::MIB]];
	}

	/**
	 * A frame cut off at any point is rejected, also before or after a whole frame.
	 * @dataProvider zstdMaximumProvider
	 */
	public function testZstdRejectsATruncatedFrame(int $maxLength): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$hello = zstd_compress('hello');
		$frames = [
			'empty' => zstd_compress(''),
			'raw' => $hello,
			'compressed' => zstd_compress(str_repeat('abc def ', 40000)),
			'several blocks' => zstd_compress(random_bytes(300000)),
			'checksum' => self::zstdChecksumFrame(),
			'skippable' => self::zstdSkippableFrame('ignored'),
		];
		foreach ($frames as $name => $frame) {
			for ($cut = 1; $cut < strlen($frame); $cut += $cut < 60 ? 1 : 29989) {
				$truncated = substr($frame, 0, -$cut);
				$places = ['alone' => $truncated, 'after a frame' => $hello . $truncated];
				if ($cut !== strlen($hello)) {   // a frame as long as the cut fills a raw block, which is then whole
					$places['before a frame'] = $truncated . $hello;
				}
				foreach ($places as $place => $data) {
					$this->assertRejects(TZstdCompressor::class, $data, $maxLength, "The {$name} frame missing {$cut} bytes, {$place}, is rejected.");
				}
			}
		}
	}

	/**
	 * Concatenated frames decode to the concatenated data and skippable frames to nothing,
	 * as zstd -d does.
	 * @dataProvider zstdMaximumProvider
	 */
	public function testZstdDecodesEveryFrame(int $maxLength): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$large = random_bytes(300000);
		$skippable = self::zstdSkippableFrame('ignored');
		$sequences = [
			['hello world', zstd_compress('hello') . zstd_compress(' world')],
			['hello', zstd_compress('') . zstd_compress('hello') . zstd_compress('')],
			['hello', $skippable . zstd_compress('hello')],
			['hello world', zstd_compress('hello') . $skippable . zstd_compress(' world') . $skippable],
			['', $skippable],
			['checksum' . 'hello', self::zstdChecksumFrame() . zstd_compress('hello')],
			[$large . 'middle' . $large, zstd_compress($large) . zstd_compress('middle') . zstd_compress($large)],
		];
		foreach ($sequences as $i => [$expected, $packed]) {
			self::assertSame($expected, TZstdCompressor::decompress($packed, $maxLength), "Sequence {$i} decodes whole.");
		}
	}

	/**
	 * A frame written as a stream does not declare its content size.
	 * @dataProvider zstdMaximumProvider
	 */
	public function testZstdDecodesAStreamedFrame(int $maxLength): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$context = zstd_compress_init();
		$data = random_bytes(200000);
		$packed = zstd_compress_add($context, $data) . zstd_compress_add($context, 'end', true);
		self::assertSame($data . 'end', TZstdCompressor::decompress($packed, $maxLength));
		$this->assertRejects(TZstdCompressor::class, substr($packed, 0, -1), $maxLength, 'The streamed frame missing a byte is rejected.');
	}

	/**
	 * @dataProvider zstdMaximumProvider
	 */
	public function testZstdRejectsDamagedData(int $maxLength): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$hello = zstd_compress('hello');
		$checksum = self::zstdChecksumFrame();
		$checksum[-1] = chr(ord($checksum[-1]) ^ 1);
		$size = $hello;
		$size[5] = "\x06";   // the declared content size, one more than the frame holds
		$reserved = $hello;
		$reserved[6] = chr(ord($reserved[6]) | 0x06);   // the reserved block type
		$damaged = [
			'trailing bytes' => $hello . 'JUNK',
			'a trailing zero' => $hello . "\0",
			'trailing junk past a header' => $hello . str_repeat('JUNK', 50),
			'a wrong checksum' => $checksum,
			'a wrong content size' => $size,
			'a reserved block type' => $reserved,
			'a damaged later frame' => $hello . $reserved,
		];
		foreach ($damaged as $name => $data) {
			$this->assertRejects(TZstdCompressor::class, $data, $maxLength, "Data with {$name} is rejected.");
		}
	}

	/**
	 * The maximum counts the output of every frame, and a bomb behind a small frame stops early.
	 */
	public function testZstdMaxLengthCountsEveryFrame(): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$packed = zstd_compress('hello') . zstd_compress(' world');
		self::assertSame('hello world', TZstdCompressor::decompress($packed, 11));
		$bomb = zstd_compress('hello') . zstd_compress(str_repeat("\0", 128 * TTestCompressionBomb::MIB), 1);
		memory_reset_peak_usage();
		$before = memory_get_usage();
		foreach ([[$packed, 10], [$packed, 5], [$bomb, TTestCompressionBomb::MIB]] as [$data, $maxLength]) {
			try {
				TZstdCompressor::decompress($data, $maxLength);
				self::fail('The frames together are longer than the maximum.');
			} catch (TIOException $e) {
				self::assertSame('compression_output_too_large', $e->getErrorCode());
				self::assertStringContainsString((string) $maxLength, str_replace(',', '', $e->getMessage()), 'The message names the whole maximum.');
			}
		}
		self::assertLessThan(48 * TTestCompressionBomb::MIB, memory_get_peak_usage() - $before, 'Decoding stops near the maximum.');
	}

	/**
	 * zstd_uncompress allocates the content size a frame declares.  Under a maximum, a frame
	 * that holds less is rejected before that.
	 */
	public function testZstdMaxLengthRejectsAFalseContentSizeBeforeAllocatingIt(): void
	{
		$this->skipIfUnavailable(TZstdCompressor::class);
		$frame = "\x28\xb5\x2f\xfd\xe0" . pack('P', 512 * TTestCompressionBomb::MIB) . "\x29\x00\x00hello";
		memory_reset_peak_usage();
		$before = memory_get_usage();
		$this->assertRejects(TZstdCompressor::class, $frame, TTestCompressionBomb::MIB, 'The frame holds 5 bytes and declares 512 MiB.');
		self::assertLessThan(48 * TTestCompressionBomb::MIB, memory_get_peak_usage() - $before);
	}

	/** @return string The zstd frame of 'checksum', a raw block with a content checksum, which the extension does not write. */
	private static function zstdChecksumFrame(): string
	{
		return "\x28\xb5\x2f\xfd\x24\x08\x41\x00\x00checksum" . substr(strrev(hash('xxh64', 'checksum', true)), 0, 4);
	}

	/** @return string A skippable zstd frame, which holds user data and decodes to nothing. */
	private static function zstdSkippableFrame(string $content): string
	{
		return "\x50\x2a\x4d\x18" . pack('V', strlen($content)) . $content;
	}

	/**
	 * Empty data under a maximum measures nothing, and the whole-string decoder then
	 * rejects it.
	 * @dataProvider measuredProvider
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	public function testMeasureOfEmptyDataLeavesTheRejectionToTheDecoder(string $codec): void
	{
		$this->skipIfUnavailable($codec);
		try {
			$codec::decompress('', 1000);
			self::fail('Empty data is not a stream.');
		} catch (TIOException $e) {
			self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode());
		}
	}

	/**
	 * @param string $data The bytes that are not whole bzip2 streams.
	 * @param string $message The failure message.
	 */
	private function assertBzip2Rejects(string $data, string $message): void
	{
		$this->assertRejects(TBzip2Compressor::class, $data, 0, $message);
	}

	/**
	 * @param class-string<TBuiltinCompressor> $codec
	 * @param string $data The bytes that do not decode.
	 * @param int $maxLength The maximum length to decode under.
	 * @param string $message The failure message.
	 */
	private function assertRejects(string $codec, string $data, int $maxLength, string $message): void
	{
		try {
			$codec::decompress($data, $maxLength);
		} catch (TIOException $e) {
			self::assertSame('builtincompressor_decompress_failed', $e->getErrorCode(), $message);
			return;
		}
		self::fail($message);
	}

	/**
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	private function skipIfUnavailable(string $codec): void
	{
		if (!$codec::isAvailable()) {
			self::markTestSkipped($codec::NAME . ' requires a PHP extension that is not loaded.');
		}
	}
}
