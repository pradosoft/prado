<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\IO\Stream\TFreeSpaceStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\TStream;
use Prado\Test\Unit\Harness\IO\TTestIOHelper;

class TFreeSpaceStreamTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TTestIOHelper::removeTempFiles();
	}

	public function testContiguousContents()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		self::assertSame('AAABBB', (string) $f, 'The reserved span is excluded from the logical view.');
	}

	public function testGetSizeIsInnerMinusReserved()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		self::assertSame(6, $f->getSize());
	}

	public function testReadSkipsReservedSpace()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$f->seek(0);
		self::assertSame('AAABBB', $f->read(100));
	}

	public function testTellAndSeekAreLogical()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$f->seek(4);                                  // logical 4 -> physical 8
		self::assertSame(4, $f->tell());
		self::assertSame('BB', $f->read(100));
	}

	public function testSeekCurAndEnd()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$f->seek(2);
		$f->seek(1, SEEK_CUR);                        // logical 3
		self::assertSame(3, $f->tell());
		self::assertSame('BBB', $f->read(100));

		$f->seek(-2, SEEK_END);                       // logical size 6 - 2 = 4
		self::assertSame(4, $f->tell());
		self::assertSame('BB', $f->read(100));
	}

	public function testEofAtLogicalEnd()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$f->seek(0);
		$f->read(100);
		self::assertTrue($f->eof());
	}

	public function testWriteFlowsThroughFreeSpace()
	{
		$f = new TFreeSpaceStream(TStream::fromString(str_repeat('.', 10)), [[3, 4]]);
		self::assertSame(6, $f->write('AAABBB'));
		$f->seek(0);
		self::assertSame('AAA....BBB', (string) $f->getStream(), 'The reserved bytes are left untouched.');
	}

	public function testReservedAtStart()
	{
		$f = new TFreeSpaceStream(TStream::fromString('####AAA'), [[0, 4]]);
		self::assertSame(3, $f->getSize());
		self::assertSame('AAA', (string) $f);
	}

	public function testConstructorPositionsPastALeadingReservedSpace()
	{
		$f = new TFreeSpaceStream(TStream::fromString('####AAA'), [[0, 4]]);
		self::assertSame('AAA', $f->read(100), 'The first read needs no explicit seek.');
		self::assertSame(0, (new TFreeSpaceStream(TStream::fromString('####AAA'), [[0, 4]]))->tell(), 'The start of the free space is logical zero.');
	}

	public function testSeekToANegativePositionThrows()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$this->expectException(\RuntimeException::class);
		$f->seek(-5);
	}

	public function testSeekCurLandingNegativeThrows()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$f->seek(1);
		$this->expectException(\RuntimeException::class);
		$f->seek(-3, SEEK_CUR);
	}

	public function testSeekWithAnUnknownWhenceThrows()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$this->expectException(\RuntimeException::class);
		$f->seek(2, 99);
	}

	public function testNonSeekableInnerDiscardsReservedSpace()
	{
		// A pipe cannot seek, so the skip reads and discards the reserved bytes.
		$res = TTestIOHelper::pipeResource('AAA####BBB');
		$f = new TFreeSpaceStream(TTestIOHelper::resourceStream($res, false), [[3, 4]]);
		self::assertSame('AAABBB', $f->read(100), 'Reserved bytes are discarded on a non-seekable inner stream.');
		TTestIOHelper::closeAny($res);
	}

	/**
	 * A non-seekable inner stream of unknown size over $data that never reports its end, as a
	 * stalled socket does: it reads '' once $data is consumed.  Each write accepts up to
	 * $accept bytes.
	 */
	private static function stalled(string $data, int $accept = PHP_INT_MAX): TFnStream
	{
		$pos = 0;
		return new TFnStream([
			'isReadable' => fn () => true,
			'isWritable' => fn () => true,
			'isSeekable' => fn () => false,
			'getSize' => fn () => null,
			'eof' => fn () => false,
			'tell' => function () use (&$pos) {
				return $pos;
			},
			'read' => function (int $length) use (&$pos, $data) {
				$chunk = substr($data, $pos, $length);
				$pos += strlen($chunk);
				return $chunk;
			},
			'write' => function (string $bytes) use (&$pos, $accept) {
				$n = min(strlen($bytes), $accept);
				$pos += $n;
				return $n;
			},
		]);
	}

	public function testConstructionWithoutAStream()
	{
		$f = new TFreeSpaceStream(null, [[3, 4]]);
		self::assertSame([[3, 4]], $f->getReservedSpaces());
	}

	public function testAnInnerStreamOfUnknownSize()
	{
		$parts = ['AAA####BBB'];
		$f = new TFreeSpaceStream(new TPumpStream(function () use (&$parts) {
			return array_shift($parts) ?? '';
		}), [[3, 4]]);
		self::assertNull($f->getSize());
		self::assertFalse($f->eof(), 'Without a size, eof() follows the inner stream.');
		try {
			$f->seek(0, SEEK_END);
			self::fail('A seek from the end needs a size.');
		} catch (\RuntimeException $e) {
			self::assertStringContainsString('unsized', $e->getMessage());
		}
		self::assertSame('AAABBB', $f->read(100));
		self::assertTrue($f->eof());
	}

	public function testANonSeekableReadStopsInAReservedSpacePastTheEnd()
	{
		$parts = ['ABCDEFGH'];
		$f = new TFreeSpaceStream(new TPumpStream(function () use (&$parts) {
			return array_shift($parts) ?? '';
		}), [[6, 10]]);
		self::assertSame('ABCDEF', $f->read(100), 'The reserved space runs past the end, so the read stops in it.');
	}

	public function testAStalledInnerStreamStopsTheRead()
	{
		$f = new TFreeSpaceStream(self::stalled('AB'), [[2, 3]]);
		self::assertSame('AB', $f->read(10), 'Discarding the reserved bytes stalls, so the read stops.');
		$f = new TFreeSpaceStream(self::stalled('AB'), [[10, 2]]);
		self::assertSame('AB', $f->read(10), 'The free bytes stall, so the read stops.');
	}

	public function testANonSeekableWriteStopsAtAReservedSpace()
	{
		$f = new TFreeSpaceStream(self::stalled(''), [[2, 3]]);
		self::assertSame(2, $f->write('ABCDEF'), 'A non-seekable inner stream cannot skip the reserved space.');
	}

	public function testAWriteStopsWhenTheInnerStreamAcceptsNothing()
	{
		$f = new TFreeSpaceStream(self::stalled('', 0), []);
		self::assertSame(0, $f->write('ABC'));
	}

	public function testTellFromInsideAReservedSpace()
	{
		$inner = TStream::fromString('AAA####BBB');
		$f = new TFreeSpaceStream($inner, [[3, 4]]);
		$inner->seek(5);
		self::assertSame(3, $f->tell(), 'A position inside a reserved space maps to the free byte after it.');
	}

	public function testWithoutReservedSpacesTheViewIsTheInnerStream()
	{
		$inner = TStream::fromString('ABCD');
		$f = new TFreeSpaceStream($inner, []);
		self::assertSame([], $f->getReservedSpaces());
		self::assertSame(4, $f->getSize());
		self::assertSame(0, $f->tell());
		self::assertSame('', $f->read(0), 'A zero-length read reads nothing.');
		self::assertSame('AB', $f->read(2));
		$f->seek(1);
		self::assertSame(1, $inner->tell());
		self::assertSame(0, $f->write(''), 'An empty write writes nothing.');
		self::assertSame(2, $f->write('xy'));
		self::assertSame('AxyD', (string) $inner);
	}

	public function testAReadThatTheFirstPassSatisfies()
	{
		$f = new TFreeSpaceStream(TStream::fromString('ABCDEFGHIJKL'), [[10, 2]]);
		self::assertSame('AB', $f->read(2), 'The space ahead is beyond the request.');
		$f = new TFreeSpaceStream(TStream::fromString('ABCD'), []);
		self::assertSame('ABC', $f->read(3));
	}

	public function testAReadAtTheEndOfTheInnerStream()
	{
		$inner = TStream::fromString('AB');
		$f = new TFreeSpaceStream($inner, [[5, 2]]);
		$inner->getContents();
		self::assertSame('', $f->read(4), 'The inner stream has ended.');
	}

	public function testANonSeekableReadThatStartsInAnEndedReservedSpace()
	{
		$pump = new TPumpStream(fn () => '');
		$pump->read(1);
		$f = new TFreeSpaceStream($pump, [[0, 3]]);
		self::assertSame('', $f->read(4), 'Nothing is left to discard or read.');
	}

	public function testAStalledFirstReadStopsTheRead()
	{
		$f = new TFreeSpaceStream(self::stalled(''), []);
		self::assertSame('', $f->read(4));
		$f = new TFreeSpaceStream(self::stalled(''), [[10, 2]]);
		self::assertSame('', $f->read(4));
		$f = new TFreeSpaceStream(self::stalled(''), [[0, 3]]);
		self::assertSame('', $f->read(4), 'Discarding the reserved bytes stalls at once.');
	}

	public function testAWriteThatTheFirstPassSatisfiesOrRefuses()
	{
		$f = new TFreeSpaceStream(self::stalled(''), [[10, 2]]);
		self::assertSame(3, $f->write('ABC'), 'The space ahead is beyond the write.');
		$f = new TFreeSpaceStream(self::stalled(''), []);
		self::assertSame(3, $f->write('ABC'));
		$f = new TFreeSpaceStream(self::stalled('', 0), [[10, 2]]);
		self::assertSame(0, $f->write('ABC'), 'The inner stream accepts nothing.');
		$f = new TFreeSpaceStream(self::stalled(''), [[0, 3]]);
		self::assertSame(0, $f->write('ABC'), 'A non-seekable inner stream cannot skip a leading reserved space.');
	}

	public function testSeekFromTheEndBeforeTheStartThrows()
	{
		$f = new TFreeSpaceStream(TStream::fromString('AAA####BBB'), [[3, 4]]);
		$this->expectException(\RuntimeException::class);
		$f->seek(-7, SEEK_END);
	}

	public function testSeekPastTheLargestPhysicalOffsetThrows()
	{
		$free = new TFreeSpaceStream(TStream::fromString('0123456789'), [[2, 3]]);
		try {
			$free->seek(PHP_INT_MAX);
			self::fail('A target whose physical offset is past PHP_INT_MAX must throw.');
		} catch (\RuntimeException $e) {
			self::assertStringContainsString('largest offset', $e->getMessage());
		}
		$free->seek(PHP_INT_MAX - 3);
		self::assertSame(PHP_INT_MAX - 3, $free->tell());
		foreach ([SEEK_CUR, SEEK_END] as $whence) {
			$free->seek(1);
			try {
				$free->seek(PHP_INT_MAX, $whence);
				self::fail('A relative target past PHP_INT_MAX must throw.');
			} catch (\RuntimeException $e) {
				self::assertStringContainsString('largest offset', $e->getMessage());
			}
		}
	}
}
