<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\IO\Stream\TBufferStream;
use Prado\IO\Stream\TLimitStream;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\Stream\TNoSeekStream;
use Prado\IO\TStream;
use Prado\Test\Unit\Harness\IO\TTestIOHelper;

class TLimitStreamTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TTestIOHelper::removeTempFiles();
	}

	private function whole(): TStream
	{
		return TStream::fromString('HEADER<payload>TRAILER');
	}

	public function testWindowContents()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		self::assertSame('<payload>', (string) $body);
	}

	public function testGetSizeCapsToLimit()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		self::assertSame(9, $body->getSize());
	}

	public function testGetSizeUnlimitedIsRemainder()
	{
		$body = new TLimitStream($this->whole(), null, 6);
		self::assertSame(strlen('HEADER<payload>TRAILER') - 6, $body->getSize());
	}

	public function testReportInnerSizeFlipsGetSize()
	{
		$full = strlen('HEADER<payload>TRAILER');
		$body = new TLimitStream($this->whole(), 9, 6);
		self::assertFalse($body->getReportInnerSize());
		self::assertSame(9, $body->getSize(), 'Default reports the window length.');

		$body->setReportInnerSize(true);
		self::assertSame($full, $body->getSize(), 'Flipped, getSize() reports the inner stream size.');

		// The constructor option sets it directly.
		$viaCtor = new TLimitStream($this->whole(), 9, 6, true);
		self::assertSame($full, $viaCtor->getSize());
	}

	public function testReadCapsToWindowAndEof()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		self::assertSame('<payl', $body->read(5));
		self::assertSame('oad>', $body->read(100));   // capped to remaining 4
		self::assertTrue($body->eof());
		self::assertSame('', $body->read(10));
	}

	public function testTellIsRelativeToWindow()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		self::assertSame(0, $body->tell());
		$body->read(3);
		self::assertSame(3, $body->tell());
	}

	public function testSeekSetAndCur()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		$body->seek(4);
		self::assertSame('load', $body->read(4));
		$body->seek(0);
		$body->seek(2, SEEK_CUR);
		self::assertSame(2, $body->tell());
	}

	public function testSeekEndIsRelativeToTheWindowEnd()
	{
		foreach ([false, true] as $reportInnerSize) {
			$body = new TLimitStream($this->whole(), 9, 6, $reportInnerSize);
			$body->seek(0, SEEK_END);
			self::assertSame(9, $body->tell());
			$body->seek(-3, SEEK_END);
			self::assertSame('ad>', $body->read(10));
		}
		$open = new TLimitStream($this->whole(), null, 6);
		$open->seek(-7, SEEK_END);
		self::assertSame('TRAILER', $open->getContents());
	}

	public function testSeekEndOfAWindowOfUnknownSizeThrows()
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			self::markTestSkipped('popen() of printf needs a POSIX shell.');
		}
		$body = new TLimitStream(TStream::fromResource(popen('printf abcdef', 'r'), true), null, 0);
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('unknown size');
		$body->seek(0, SEEK_END);
	}

	public function testSeekBeforeTheWindowStartThrows()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		$this->expectException(\RuntimeException::class);
		$body->seek(-1);
	}

	public function testSeekEndLandingBeforeTheWindowThrows()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('before the window start');
		$body->seek(-10, SEEK_END);
	}

	public function testSeekCurLandingBeforeTheWindowThrows()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		$body->seek(2);
		$this->expectException(\RuntimeException::class);
		$body->seek(-5, SEEK_CUR);
	}

	public function testSeekUnknownWhenceThrows()
	{
		$body = new TLimitStream($this->whole(), 9, 6);
		$this->expectException(\RuntimeException::class);
		$body->seek(1, 99);
	}

	// ---- Issue #1689: the constructor positions the inner stream for every offset ----

	public function testWindowAtOffsetZeroOverAMovedSeekableStreamReadsFromZero()
	{
		$s = TStream::fromString('0123456789ABCDEF');
		$s->seek(7);
		$w = new TLimitStream($s, 5, 0);
		self::assertSame(0, $w->tell(), 'The window starts at its offset, not at the inner position.');
		self::assertFalse($w->eof());
		self::assertSame('01234', $w->getContents());
		self::assertTrue($w->eof());
	}

	public function testDefaultWindowStartsAtZeroOfAMovedSeekableStream()
	{
		$s = TStream::fromString('0123456789ABCDEF');
		$s->seek(7);
		$w = new TLimitStream($s);
		self::assertSame(0, $w->tell());
		self::assertSame('0123456789ABCDEF', $w->getContents());
	}

	public function testWindowFromTheCurrentPositionPassesTell()
	{
		$s = TStream::fromString('0123456789ABCDEF');
		$s->seek(7);
		$w = new TLimitStream($s, 5, $s->tell());
		self::assertSame(0, $w->tell());
		self::assertSame('789AB', $w->getContents());
	}

	public function testNonSeekableSourceIsSkippedToTheAbsoluteOffset()
	{
		$p = new TNoSeekStream(TStream::fromString('0123456789ABCDEF'));
		$p->read(3);
		$w = new TLimitStream($p, 5, 6);
		self::assertSame(0, $w->tell(), 'The bytes discarded are counted from the inner position.');
		self::assertSame('6789A', $w->getContents());
		self::assertTrue($w->eof());
	}

	public function testNonSeekablePipeIsSkippedToTheAbsoluteOffset()
	{
		$pipe = TTestIOHelper::pipeResource('0123456789ABCDEF');
		$p = TStream::fromResource($pipe, false);
		self::assertSame('012', $p->read(3));
		$w = new TLimitStream($p, 5, 6);
		self::assertSame(0, $w->tell());
		self::assertSame('6789A', $w->getContents());
		$p->close();
		TTestIOHelper::closeAny($pipe);
	}

	public function testNonSeekableSourceSkipsMoreThanAChunk()
	{
		$offset = 2 * TLimitStream::CHUNK_SIZE + 5;
		$p = new TNoSeekStream(TStream::fromString(str_repeat('.', $offset) . 'tail'));
		$w = new TLimitStream($p, null, $offset);
		self::assertSame(0, $w->tell());
		self::assertSame('tail', $w->getContents());
	}

	public function testNonSeekableSourceAtTheOffsetIsLeftInPlace()
	{
		$p = new TNoSeekStream(TStream::fromString('0123456789ABCDEF'));
		$p->read(6);
		$w = new TLimitStream($p, 5, 6);
		self::assertSame(0, $w->tell());
		self::assertSame('6789A', $w->getContents());
	}

	public function testNonSeekableSourcePastTheOffsetThrows()
	{
		$p = new TNoSeekStream(TStream::fromString('0123456789ABCDEF'));
		$p->read(8);
		$this->expectException(\RuntimeException::class);
		self::expectExceptionMessage('offset 6');
		new TLimitStream($p, 5, 6);
	}

	public function testNonSeekableSourceShorterThanTheOffsetIsAnEmptyWindow()
	{
		$p = new TNoSeekStream(TStream::fromString('0123'));
		$w = new TLimitStream($p, 5, 6);
		self::assertSame('', $w->getContents());
		self::assertTrue($w->eof());
	}

	public function testSourceWithoutAPositionThrows()
	{
		$this->expectException(\RuntimeException::class);
		new TLimitStream(new TBufferStream(), 5);
	}

	// ---- Issue #1690: null is the remainder, a negative limit or offset throws ----

	public function testNullLimitIsTheRemainder()
	{
		$body = new TLimitStream($this->whole(), null, 15);
		self::assertSame('TRAILER', $body->getContents());
		self::assertTrue($body->eof());
	}

	public function testZeroLimitIsAnEmptyWindow()
	{
		$body = new TLimitStream($this->whole(), 0, 6);
		self::assertSame(0, $body->getSize());
		self::assertTrue($body->eof());
		self::assertSame('', $body->read(10));
	}

	public function testNegativeLimitThrows()
	{
		$this->expectException(\InvalidArgumentException::class);
		new TLimitStream($this->whole(), -1);
	}

	public function testNegativeOffsetThrows()
	{
		foreach ([5, null] as $limit) {
			try {
				new TLimitStream($this->whole(), $limit, -1);
				self::fail('A negative offset must throw.');
			} catch (\InvalidArgumentException $e) {
				self::assertStringContainsString('offset cannot be negative', $e->getMessage());
			}
		}
	}

	public function testEofAtTheLimit()
	{
		$l = new TLimitStream($this->whole(), 3, 6);
		self::assertFalse($l->eof());
		self::assertSame('<pa', $l->read(10));
		self::assertTrue($l->eof(), 'The window ends at the limit before the inner stream does.');
	}

	public function testGetSizeOfAnInnerStreamOfUnknownSize()
	{
		$l = new TLimitStream(new TPumpStream(fn () => ''), 4);
		self::assertNull($l->getSize());
	}

	public function testNonSeekableSourceAlreadyAtItsEndIsAnEmptyWindow()
	{
		$pump = new TPumpStream(fn () => '');
		$pump->read(1);
		self::assertTrue($pump->eof());
		$l = new TLimitStream($pump, 4, 5);
		self::assertSame('', $l->read(4));
	}

	public function testNonSeekableSourceThatEndsWhileSkippingIsAnEmptyWindow()
	{
		$parts = ['ab'];
		$pump = new TPumpStream(function () use (&$parts) {
			return array_shift($parts) ?? '';
		});
		$l = new TLimitStream($pump, 4, 5);
		self::assertSame(2, $pump->tell(), 'The skip consumed the source.');
		self::assertSame('', $l->read(4));
	}

	public function testStalledNonSeekableSourceStopsTheSkip()
	{
		$reads = 0;
		$stalled = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => false,
			'read' => function (int $length) use (&$reads) {
				$reads++;
				return '';
			},
		]);
		new TLimitStream($stalled, 4, 5);
		self::assertSame(1, $reads, 'The skip stops at the first empty read.');
	}

	public function testSeekPastTheLargestInnerOffsetThrows()
	{
		$body = new TLimitStream(TStream::fromString('HEADER<payload>TRAILER'), 9, 6);
		try {
			$body->seek(PHP_INT_MAX);
			self::fail('A target past PHP_INT_MAX in the inner stream must throw.');
		} catch (\RuntimeException $e) {
			self::assertStringContainsString('largest offset', $e->getMessage());
		}
		$body->seek(1);
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('largest offset');
		$body->seek(PHP_INT_MAX, SEEK_CUR);
	}

	public function testSeekToTheLargestOffsetThatFitsReachesTheInnerStream()
	{
		$inner = $this->createMock(\Psr\Http\Message\StreamInterface::class);
		$inner->method('tell')->willReturn(6);
		$inner->method('isSeekable')->willReturn(true);
		$inner->expects(self::once())->method('seek')->with(PHP_INT_MAX, SEEK_SET);
		$body = new TLimitStream($inner, null, 6);
		$body->seek(PHP_INT_MAX - 6);
	}

	public function testWindowPastTheEndOfANonSeekablePipeStandsAtZero()
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			self::markTestSkipped('popen() of printf needs a POSIX shell.');
		}
		$body = new TLimitStream(TStream::fromResource(popen('printf abcd', 'r'), true), 9, 6);
		self::assertSame('', $body->getContents());
		self::assertTrue($body->eof());
		self::assertSame(0, $body->tell());
	}
}
