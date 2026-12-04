<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\Exceptions\TIOException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Stream\TReservedSpaceMode;
use Prado\IO\Stream\TReservedSpaceStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\TStream;

class TReservedSpaceStreamTest extends \PHPUnit\Framework\TestCase
{
	private function reserved(string $data, array $spaces, string $mode = TReservedSpaceMode::Clip): TReservedSpaceStream
	{
		$s = new TReservedSpaceStream(TStream::fromString($data), $spaces, $mode);
		$s->seek(0);
		return $s;
	}

	public function testNormalizesAndMergesSpaces()
	{
		$s = new TReservedSpaceStream(TStream::fromString(str_repeat('.', 20)), [[8, 4], [10, 5], [2, 2]]);
		self::assertSame([[2, 2], [8, 7]], $s->getReservedSpaces(), 'Overlapping/touching spaces merge, sorted by offset.');
	}

	public function testAddReservedSpace()
	{
		$s = new TReservedSpaceStream(TStream::fromString(str_repeat('.', 20)), [[2, 2]]);
		$s->addReservedSpace(8, 4);
		self::assertSame([[2, 2], [8, 4]], $s->getReservedSpaces());
	}

	public function testInvalidSpaceThrows()
	{
		$this->expectException(TInvalidDataValueException::class);
		new TReservedSpaceStream(TStream::fromString('....'), [[1, 0]]);   // non-positive length
	}

	public function testAddressingIsOneToOne()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]]);
		self::assertSame(16, $s->getSize(), 'getSize() reports the full inner size.');
		$s->seek(12);
		self::assertSame(12, $s->tell(), 'tell() is the physical position.');
	}

	public function testClipReadStopsAtBoundaryAndResumes()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]]);
		self::assertSame('ABCDEFGH', $s->read(100), 'Read clips at the reserved boundary.');
		self::assertSame(8, $s->tell());
		self::assertSame('', $s->read(100), 'A position at the reserved start reads nothing.');
		$s->seek(12);
		self::assertSame('IJKL', $s->read(100), 'Reading resumes past the reserved space.');
	}

	public function testClipWriteStopsAtBoundary()
	{
		$s = $this->reserved(str_repeat('.', 20), [[8, 4]]);
		self::assertSame(8, $s->write(str_repeat('A', 12)), 'Write clips at the reserved boundary.');
		$s->seek(0);
		self::assertSame('AAAAAAAA............', (string) $s->getStream(), 'The reserved bytes are untouched.');
	}

	public function testSkipReadJumpsOverReservedSpace()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]], TReservedSpaceMode::Skip);
		self::assertSame('ABCDEFGHIJKL', $s->read(100), 'Skip mode reads across the reserved space.');
	}

	public function testSkipWriteJumpsOverReservedSpace()
	{
		$s = $this->reserved(str_repeat('.', 16), [[8, 4]], TReservedSpaceMode::Skip);
		self::assertSame(12, $s->write(str_repeat('A', 12)));
		$s->seek(0);
		self::assertSame('AAAAAAAA####AAAA', str_replace('.', '#', (string) $s->getStream()), 'Reserved bytes stay as the original (dots), free bytes written.');
	}

	public function testFailReadOverlappingThrows()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]], TReservedSpaceMode::Fail);
		$this->expectException(TIOException::class);
		$s->read(100);
	}

	public function testFailReadUpToBoundarySucceeds()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]], TReservedSpaceMode::Fail);
		self::assertSame('ABCDEFGH', $s->read(8), 'A read ending exactly at the boundary does not overlap.');
	}

	public function testFailWriteOverlappingThrows()
	{
		$s = $this->reserved(str_repeat('.', 20), [[8, 4]], TReservedSpaceMode::Fail);
		$this->expectException(TIOException::class);
		$s->write(str_repeat('A', 12));
	}

	public function testModeAccessor()
	{
		$s = new TReservedSpaceStream(TStream::fromString('....'));
		self::assertSame(TReservedSpaceMode::Clip, $s->getMode());
		$s->setMode(TReservedSpaceMode::Skip);
		self::assertSame(TReservedSpaceMode::Skip, $s->getMode());
	}

	public function testSetModeRejectsAnUnknownMode()
	{
		$s = new TReservedSpaceStream(TStream::fromString('....'));
		$this->expectException(TInvalidDataValueException::class);
		$s->setMode('bogus');
	}

	public function testFailReadNearEofIgnoresAnUnreachableSpace()
	{
		// The stream ends at 6 and the reserved space starts at 8: a large read request can
		// never touch it, so Fail mode returns the remaining bytes without throwing.
		$s = $this->reserved('ABCDEF', [[8, 4]], TReservedSpaceMode::Fail);
		self::assertSame('ABCDEF', $s->read(100));
	}

	public function testFailReadFromInsideAReservedSpaceThrows()
	{
		$s = $this->reserved('ABCDEFGH####IJKL', [[8, 4]], TReservedSpaceMode::Fail);
		$s->seek(9);
		$this->expectException(TIOException::class);
		$s->read(1);
	}

	public function testFailWriteUpToBoundarySucceeds()
	{
		$s = $this->reserved(str_repeat('.', 20), [[8, 4]], TReservedSpaceMode::Fail);
		self::assertSame(8, $s->write(str_repeat('A', 8)), 'A write ending exactly at the boundary does not overlap.');
	}

	// ---- Issue #1694: Clip mode at a reserved space ----

	public function testGetContentsAcrossAReservedSpaceInClipMode()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4]]);
		self::assertSame('01234567', $s->getContents(), 'Clip stops at the first reserved space.');
		self::assertFalse($s->eof(), 'The stream is not at its end.');
		self::assertSame(8, $s->tell());
		self::assertSame('', $s->read(10));
		self::assertSame('', $s->read(10), 'Every read at the reserved space is empty.');
		self::assertSame('01234567', (string) $s, 'A string cast is clipped the same way.');
	}

	public function testGetContentsAcrossAReservedSpaceInSkipMode()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4]], TReservedSpaceMode::Skip);
		self::assertSame('01234567CDEFGHIJ', $s->getContents());
		self::assertTrue($s->eof());
	}

	public function testGetContentsAcrossAReservedSpaceInFailMode()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4]], TReservedSpaceMode::Fail);
		$this->expectException(TIOException::class);
		$s->getContents();
	}

	public function testClipReadInsideAReservedSpaceIsEmptyAndNotEof()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4]]);
		$s->seek(10);
		self::assertSame('', $s->read(10));
		self::assertFalse($s->eof());
		self::assertSame(10, $s->tell(), 'The position does not move.');
		self::assertSame(0, $s->write('xx'), 'A write inside the reserved space writes nothing.');
	}

	public function testGetReservedSpaceAt()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4], [16, 2]]);
		self::assertNull($s->getReservedSpaceAt(), 'Position 0 is free.');
		self::assertNull($s->getReservedSpaceAt(7));
		self::assertSame([8, 4], $s->getReservedSpaceAt(8));
		self::assertSame([8, 4], $s->getReservedSpaceAt(11));
		self::assertNull($s->getReservedSpaceAt(12), 'The end of a space is free.');
		self::assertSame([16, 2], $s->getReservedSpaceAt(17));
		$s->seek(9);
		self::assertSame([8, 4], $s->getReservedSpaceAt(), 'Null asks about the current position.');
	}

	public function testClipEofLoopMakesNoProgressAtAReservedSpace()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4]]);
		$buffer = '';
		$passes = 0;
		while (!$s->eof() && $passes < 25) {
			$buffer .= $s->read(8192);
			$passes++;
		}
		self::assertSame(25, $passes, 'Only the counter ends a loop on eof() alone.');
		self::assertSame('01234567', $buffer);
		self::assertSame(8, $s->tell());
	}

	public function testClipReaderSeeksPastEachReservedSpace()
	{
		$s = $this->reserved('0123456789ABCDEFGHIJ', [[8, 4], [16, 2]]);
		$buffer = '';
		$passes = 0;
		while (!$s->eof() && $passes++ < 25) {
			$chunk = $s->read(8192);
			if ($chunk !== '') {
				$buffer .= $chunk;
				continue;
			}
			$space = $s->getReservedSpaceAt();
			if ($space === null) {
				break;
			}
			$s->seek($space[0] + $space[1]);
		}
		self::assertSame('01234567CDEFIJ', $buffer, 'The reader collects every free byte.');
		self::assertTrue($s->eof());
		self::assertLessThan(25, $passes);
	}

	public function testFailWriteFromInsideAReservedSpaceThrows()
	{
		$s = $this->reserved(str_repeat('.', 20), [[8, 4]], TReservedSpaceMode::Fail);
		$s->seek(9);
		try {
			$s->write('A');
			self::fail('A write at a reserved byte fails.');
		} catch (TIOException $e) {
			self::assertSame('reservedspace_access_denied', $e->getErrorCode());
		}
	}

	public function testWritesThatReachNoReservedSpace()
	{
		foreach ([TReservedSpaceMode::Clip, TReservedSpaceMode::Fail] as $mode) {
			$s = $this->reserved(str_repeat('.', 20), [[8, 4]], $mode);
			self::assertSame(4, $s->write('AAAA'), "A {$mode} write before the space is whole.");
			$s->seek(12);
			self::assertSame(4, $s->write('BBBB'), "A {$mode} write after the last space is whole.");
			self::assertSame('AAAA........BBBB....', (string) $s->getStream());
		}
	}

	public function testFailReadOverAnInnerStreamOfUnknownSize()
	{
		$pos = 0;
		$data = 'ABCDEFGH####IJKL';
		$inner = new TFnStream([
			'isReadable' => fn () => true,
			'getSize' => fn () => null,
			'tell' => function () use (&$pos) {
				return $pos;
			},
			'read' => function (int $length) use (&$pos, $data) {
				$chunk = substr($data, $pos, $length);
				$pos += strlen($chunk);
				return $chunk;
			},
		]);
		$s = new TReservedSpaceStream($inner, [[8, 4]], TReservedSpaceMode::Fail);
		self::assertSame('ABCD', $s->read(4), 'A read short of the space succeeds.');
		$this->expectException(TIOException::class);
		$s->read(100);   // without a size, the whole requested length counts toward the overlap
	}

	public static function malformedSpaces(): array
	{
		return [
			'end past PHP_INT_MAX' => [[[PHP_INT_MAX, 5]]],
			'huge length' => [[[2, PHP_INT_MAX]]],
			'one element' => [[[1]]],
			'three elements' => [[[1, 2, 3]]],
			'floats' => [[[1.5, 2.5]]],
			'letters' => [[['a', 'b']]],
			'not an array' => [[5]],
			'null' => [[[null, 2]]],
			'string past PHP_INT_MAX' => [[['99999999999999999999', '1']]],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('malformedSpaces')]
	public function testMalformedSpaceThrows(array $spaces): void
	{
		try {
			new TReservedSpaceStream(TStream::fromString('abcdefgh'), $spaces);
			self::fail('The constructor must refuse a malformed space.');
		} catch (TInvalidDataValueException) {
		}
		$stream = new TReservedSpaceStream(TStream::fromString('abcdefgh'));
		$this->expectException(TInvalidDataValueException::class);
		$stream->setReservedSpaces($spaces);
	}

	public function testSpaceEndingAtPhpIntMaxAndDigitStringsAreAccepted(): void
	{
		$stream = new TReservedSpaceStream(TStream::fromString('abcdefgh'), [[PHP_INT_MAX - 5, 5], ['1', '2']]);
		self::assertSame([[1, 2], [PHP_INT_MAX - 5, 5]], $stream->getReservedSpaces());
	}
}
