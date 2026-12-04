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

	public function testBzip2ChecksTheMaxLengthAfterDecoding(): void
	{
		$this->skipIfUnavailable(TBzip2Compressor::class);
		$packed = TBzip2Compressor::compress(str_repeat("\0", 2 * TTestCompressionBomb::MIB));
		try {
			TBzip2Compressor::decompress($packed, TTestCompressionBomb::MIB);
			self::fail('bzip2 rejects data longer than the maximum.');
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
	 * @param class-string<TBuiltinCompressor> $codec
	 */
	private function skipIfUnavailable(string $codec): void
	{
		if (!$codec::isAvailable()) {
			self::markTestSkipped($codec::NAME . ' requires a PHP extension that is not loaded.');
		}
	}
}
