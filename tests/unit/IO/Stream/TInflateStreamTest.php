<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\Exceptions\TIOException;
use Prado\IO\Stream\IStreamDecoratorPooling;
use Prado\IO\Stream\TDeflateStream;
use Prado\IO\Stream\TInflateStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\TStream;
use Prado\Prado;

class TInflateStreamTest extends \PHPUnit\Framework\TestCase
{
	private string $plain = 'The quick brown fox. The quick brown fox. The quick brown fox.';

	public function testDecodesNativeZlib()
	{
		$compressed = gzcompress($this->plain);   // zlib (ZLIB_ENCODING_DEFLATE)
		$out = (new TInflateStream(TStream::fromString($compressed)))->getContents();
		self::assertSame($this->plain, $out);
	}

	public function testDecodesNativeGzip()
	{
		$compressed = gzencode($this->plain);      // gzip (ZLIB_ENCODING_GZIP)
		$out = (new TInflateStream(TStream::fromString($compressed), ZLIB_ENCODING_GZIP))->getContents();
		self::assertSame($this->plain, $out);
	}

	public function testDecodesNativeRaw()
	{
		$compressed = gzdeflate($this->plain);     // raw (ZLIB_ENCODING_RAW)
		$out = (new TInflateStream(TStream::fromString($compressed), ZLIB_ENCODING_RAW))->getContents();
		self::assertSame($this->plain, $out);
	}

	public function testRoundTripWithDeflateStream()
	{
		$path = tempnam(sys_get_temp_dir(), 'pradozlib');
		$deflate = new TDeflateStream(TStream::fromFile($path, 'wb'));
		$deflate->write($this->plain);
		$deflate->close();   // write-side: flushes the compressed bytes to the file
		$inflated = (new TInflateStream(TStream::fromFile($path, 'rb')))->getContents();
		@unlink($path);
		self::assertSame($this->plain, $inflated);
	}

	public function testEofAndTellTrackTransformedBytes()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress($this->plain)));
		self::assertFalse($s->eof());
		$all = $s->getContents();
		self::assertSame(strlen($this->plain), strlen($all));
		self::assertTrue($s->eof());
		self::assertSame(strlen($this->plain), $s->tell());
		self::assertNull($s->getSize(), 'The decompressed size is not known ahead of time.');
	}

	public function testAnInvalidEncodingThrowsInitFailed()
	{
		$i = new TInflateStream(TStream::fromString(gzcompress('data')), 99);
		try {
			$i->read(4);
			self::fail('An encoding outside ZLIB_ENCODING_* cannot create a context.');
		} catch (TIOException $e) {
			self::assertSame('inflatestream_init_failed', $e->getErrorCode());
		}
	}

	public function testForwardOnly()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress($this->plain)));
		self::assertFalse($s->isSeekable());
		self::assertFalse($s->isWritable());
		$this->expectException(\RuntimeException::class);
		$s->seek(0);
	}

	public function testRecycleReusesTheStreamForANewInput()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress('alpha alpha alpha')));
		self::assertInstanceOf(IStreamDecoratorPooling::class, $s);
		self::assertSame('alpha alpha alpha', $s->getContents());
		self::assertTrue($s->eof());

		$s->recycle(TStream::fromString(gzcompress('beta beta beta beta')));   // recycle for a new source
		self::assertFalse($s->eof(), 'A recycled stream is not at end.');
		self::assertSame(0, $s->tell(), 'A recycled stream restarts its position.');
		self::assertSame('beta beta beta beta', $s->getContents());
	}

	public function testReleaseUnbindsTheInnerStream()
	{
		$inner = TStream::fromString(gzcompress('payload'));
		$s = new TInflateStream($inner);
		self::assertSame('payload', $s->getContents());

		self::assertSame($inner, $s->release(), 'release() returns the inner stream.');

		$s->recycle(TStream::fromString(gzcompress('again')));   // unbound, then reused
		self::assertSame('again', $s->getContents());
	}

	public function testReadZeroOrNegativeLengthReturnsEmpty()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress($this->plain)));
		self::assertSame('', $s->read(0));
		self::assertSame('', $s->read(-5));
		self::assertSame(0, $s->tell(), 'A zero-length read consumes nothing.');
		self::assertSame($this->plain, $s->getContents());
	}

	public function testDecodesEmptyInput()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress('')));
		self::assertSame('', $s->getContents());
		self::assertTrue($s->eof());
	}

	public function testSmallReadsSpanMultipleChunks()
	{
		$plain = str_repeat('The quick brown fox jumps. ', 4000);   // > the 8192 chunk, after decompression
		$s = new TInflateStream(TStream::fromString(gzcompress($plain)));
		$out = '';
		while (!$s->eof()) {
			$out .= $s->read(100);   // small reads exercise the offset buffer and its compaction
		}
		self::assertSame($plain, $out);
		self::assertSame(strlen($plain), $s->tell());
	}

	public function testIsReadableReflectsTheInnerStream()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress($this->plain)));
		self::assertTrue($s->isReadable());
	}

	public function testRecycleWithoutAStreamResetsOverTheRewoundInner()
	{
		$inner = TStream::fromString(gzcompress($this->plain));
		$s = new TInflateStream($inner);
		self::assertSame($this->plain, $s->getContents());

		$inner->rewind();
		$s->recycle();   // keep the inner, reset the decode state
		self::assertFalse($s->eof());
		self::assertSame(0, $s->tell());
		self::assertSame($this->plain, $s->getContents());
	}

	public function testReleaseTwiceThenUseThrows()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress($this->plain)));
		self::assertNotNull($s->release(), 'The first release returns the inner stream.');
		self::assertNull($s->release(), 'A second release reports no bound stream.');

		$this->expectException(\Error::class);
		$s->getContents();   // unbound: reading throws
	}

	public function testWriteThrows()
	{
		$s = new TInflateStream(TStream::fromString(gzcompress('x')));
		self::assertFalse($s->isWritable());
		$this->expectException(\RuntimeException::class);
		$s->write('x');
	}

	public function testAnInnerStreamAlreadyAtItsEndInflatesNothing()
	{
		$inner = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => true,
		]);
		$s = new TInflateStream($inner, ZLIB_ENCODING_RAW);
		self::assertSame('', $s->read(10));
		self::assertTrue($s->eof());
	}

	public function testAStalledInnerStreamEndsTheInput()
	{
		$inner = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => false,
			'read' => fn (int $length) => '',
		]);
		$s = new TInflateStream($inner, ZLIB_ENCODING_RAW);
		self::assertSame('', $s->read(10));
		self::assertTrue($s->eof());
	}

	// ---- Issue #1744: damaged and truncated input ----

	/** Returns 86,890 bytes of text that compress to several inflate chunks. */
	private function longText(): string
	{
		$text = '';
		for ($i = 0; $i < 2000; $i++) {
			$text .= "line $i: " . md5((string) $i) . "\n";
		}
		return $text;
	}

	/**
	 * Runs a callback under {@see Prado::phpErrorHandler()}, which throws for a warning.
	 * @param callable $callback The code to run.
	 * @return mixed The callback's result.
	 */
	private function withThrowingErrorHandler(callable $callback): mixed
	{
		set_error_handler([Prado::class, 'phpErrorHandler']);
		try {
			return $callback();
		} finally {
			restore_error_handler();
		}
	}

	/** Asserts that reading $s to its end throws a TIOException with the error code $code. */
	private function assertReadFails(TInflateStream $s, string $code): void
	{
		try {
			$this->withThrowingErrorHandler(fn () => $s->getContents());
			self::fail('A TIOException is thrown.');
		} catch (TIOException $e) {
			self::assertSame($code, $e->getErrorCode());
		}
	}

	public function testDamagedDataThrowsTIOException()
	{
		$z = gzcompress($this->longText());
		$bad = substr_replace($z, str_repeat("\xFF", 40), 100, 40);
		$this->assertReadFails(new TInflateStream(TStream::fromString($bad), ZLIB_ENCODING_DEFLATE), 'inflatestream_data_error');
	}

	public function testDataAfterTheEndOfTheStreamInALaterChunkThrows()
	{
		$parts = [gzcompress('abc'), 'not compressed'];
		$inner = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => function () use (&$parts) {
				return $parts === [];
			},
			'read' => function (int $length) use (&$parts) {
				return array_shift($parts) ?? '';
			},
		]);
		$this->assertReadFails(new TInflateStream($inner), 'inflatestream_data_error');
	}

	public function testTruncatedDataThrowsAtItsEnd()
	{
		$z = gzcompress($this->longText());
		foreach ([1, 2, 10, 100, intdiv(strlen($z), 2), strlen($z) - 4, strlen($z) - 1] as $cut) {
			$this->assertReadFails(new TInflateStream(TStream::fromString(substr($z, 0, $cut))), 'inflatestream_truncated');
		}
		$gz = gzencode($this->longText());
		foreach ([5, intdiv(strlen($gz), 2), strlen($gz) - 8, strlen($gz) - 1] as $cut) {
			$this->assertReadFails(new TInflateStream(TStream::fromString(substr($gz, 0, $cut)), ZLIB_ENCODING_GZIP), 'inflatestream_truncated');
		}
		$raw = gzdeflate($this->longText());
		$this->assertReadFails(new TInflateStream(TStream::fromString(substr($raw, 0, intdiv(strlen($raw), 2))), ZLIB_ENCODING_RAW), 'inflatestream_truncated');
	}

	public function testTheBytesBeforeAFaultAreReadFirst()
	{
		$text = $this->longText();
		$z = gzcompress($text);
		$s = new TInflateStream(TStream::fromString(substr($z, 0, intdiv(strlen($z), 2))));
		$out = '';
		try {
			$this->withThrowingErrorHandler(function () use ($s, &$out) {
				while (!$s->eof()) {
					$out .= $s->read(1000);
				}
			});
			self::fail('A TIOException is thrown.');
		} catch (TIOException $e) {
			self::assertSame('inflatestream_truncated', $e->getErrorCode());
		}
		self::assertGreaterThan(0, strlen($out));
		self::assertStringStartsWith($out, $text, 'The bytes before the fault are the plain bytes.');
		self::assertSame(strlen($out), $s->tell());
		self::assertFalse($s->eof(), 'A stream a fault ended is not at its end.');
		$this->expectException(TIOException::class);
		$s->read(10);
	}

	public function testAWholeStreamReadsToItsEndWithoutAnException()
	{
		$text = $this->longText();
		foreach ([ZLIB_ENCODING_DEFLATE => gzcompress($text), ZLIB_ENCODING_GZIP => gzencode($text), ZLIB_ENCODING_RAW => gzdeflate($text)] as $encoding => $z) {
			$s = new TInflateStream(TStream::fromString($z), $encoding);
			self::assertSame($text, $this->withThrowingErrorHandler(fn () => $s->getContents()));
			self::assertTrue($s->eof());
			self::assertSame('', $s->read(10));
		}
	}

	public function testGzipMembersInSeparateChunksReadAsOne()
	{
		$parts = [gzencode('first '), gzencode('second')];
		$inner = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => function () use (&$parts) {
				return $parts === [];
			},
			'read' => function (int $length) use (&$parts) {
				return array_shift($parts) ?? '';
			},
		]);
		$s = new TInflateStream($inner, ZLIB_ENCODING_GZIP);
		self::assertSame('first second', $s->getContents());
		self::assertTrue($s->eof());
	}

	public function testRecycleClearsAFault()
	{
		$z = gzcompress($this->plain);
		$s = new TInflateStream(TStream::fromString(substr($z, 0, 5)));
		$this->assertReadFails($s, 'inflatestream_truncated');
		$s->recycle(TStream::fromString($z));
		self::assertSame($this->plain, $s->getContents());
		self::assertTrue($s->eof());
	}
}
