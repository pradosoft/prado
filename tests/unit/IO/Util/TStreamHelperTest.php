<?php

namespace Prado\Test\Unit\IO\Util;

use PHPUnit\Framework\Attributes\DataProvider;
use Prado\IO\Stream\TFnStream;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\TStream;
use Prado\IO\Util\TStreamHelper;

class TStreamHelperTest extends \PHPUnit\Framework\TestCase
{
	public function testCopyToStreamCopiesAll()
	{
		$src = TStream::fromString('hello world');
		$dst = TStream::fromMemory();
		$n = TStreamHelper::copyToStream($src, $dst);
		self::assertSame(11, $n);
		$dst->rewind();
		self::assertSame('hello world', $dst->getContents());
	}

	public function testCopyToStreamRespectsMaxLength()
	{
		$src = TStream::fromString('hello world');
		$dst = TStream::fromMemory();
		$n = TStreamHelper::copyToStream($src, $dst, 5);
		self::assertSame(5, $n);
		$dst->rewind();
		self::assertSame('hello', $dst->getContents());
		self::assertSame(' world', $src->getContents(), 'The source is left after the copied region.');
	}

	public function testCopyToStreamEmptySourceCopiesNothing()
	{
		$src = TStream::fromMemory();   // empty
		$dst = TStream::fromMemory();
		self::assertSame(0, TStreamHelper::copyToStream($src, $dst), 'Copying an empty source copies zero bytes.');
		$dst->rewind();
		self::assertSame('', $dst->getContents());
	}

	// ---- copyRange ------------------------------------------------------------

	public function testCopyRangeCopiesAnExactWindow()
	{
		$src = TStream::fromString('HEADER' . 'PAYLOAD' . 'TRAILER');
		$dst = TStream::fromMemory();
		self::assertSame(7, TStreamHelper::copyRange($src, 6, 7, $dst));
		$dst->rewind();
		self::assertSame('PAYLOAD', $dst->getContents());
	}

	public function testCopyRangeSpansMultipleChunks()
	{
		$payload = random_bytes(3 * TStreamHelper::CHUNK_SIZE + 123);
		$src = TStream::fromString('..' . $payload . '..');
		$dst = TStream::fromMemory();
		self::assertSame(strlen($payload), TStreamHelper::copyRange($src, 2, strlen($payload), $dst));
		$dst->rewind();
		self::assertSame($payload, $dst->getContents(), 'Every byte of a many-chunk range arrives in order.');
	}

	public function testCopyRangeCopiesNothingForAZeroLength()
	{
		$src = TStream::fromString('HEADER');
		$dst = TStream::fromMemory();
		self::assertSame(0, TStreamHelper::copyRange($src, 3, 0, $dst), 'A zero-length range copies zero bytes.');
		$dst->rewind();
		self::assertSame('', $dst->getContents());
	}

	public function testCopyRangeCopiesToTheSourceEnd()
	{
		$src = TStream::fromString('HEADER' . 'PAYLOAD');
		$dst = TStream::fromMemory();
		self::assertSame(7, TStreamHelper::copyRange($src, 6, 7, $dst), 'A range ending exactly at end of stream copies without throwing.');
		$dst->rewind();
		self::assertSame('PAYLOAD', $dst->getContents());
	}

	public function testCopyRangeRejectsANegativeLength()
	{
		$this->expectException(\InvalidArgumentException::class);
		TStreamHelper::copyRange(TStream::fromString('abc'), 0, -1, TStream::fromMemory());
	}

	public function testCopyRangeThrowsWhenTheSourceEndsBeforeTheRange()
	{
		$this->expectException(\RuntimeException::class);
		TStreamHelper::copyRange(TStream::fromString('short'), 0, 999, TStream::fromMemory());
	}

	public function testCopyRangeThrowsOnANonSeekableSource()
	{
		$pump = new TPumpStream(fn (int $n): string => str_repeat('x', $n));
		$this->expectException(\RuntimeException::class);
		TStreamHelper::copyRange($pump, 4, 4, TStream::fromMemory());
	}

	public function testHashMatchesNativeAndRestoresPosition()
	{
		$data = 'The quick brown fox';
		$s = TStream::fromString($data);
		$s->seek(4);                                   // a non-zero starting position
		self::assertSame(hash('sha256', $data), TStreamHelper::hash($s));
		self::assertSame(4, $s->tell(), 'The position is restored after hashing.');
	}

	public function testHashRawOutputAndAlgorithm()
	{
		$data = 'payload';
		$s = TStream::fromString($data);
		self::assertSame(hash('crc32b', $data), TStreamHelper::hash($s, 'crc32b'));
		self::assertSame(hash('sha1', $data, true), TStreamHelper::hash($s, 'sha1', true));
	}

	public function testReadLineStopsAtNewline()
	{
		$s = TStream::fromString("first\nsecond\nthird");
		self::assertSame("first\n", TStreamHelper::readLine($s));
		self::assertSame("second\n", TStreamHelper::readLine($s));
		self::assertSame('third', TStreamHelper::readLine($s), 'The last line has no trailing newline.');
		self::assertSame('', TStreamHelper::readLine($s), 'End of stream yields an empty line.');
	}

	public function testReadLineRespectsMaxLength()
	{
		$s = TStream::fromString("abcdef\n");
		self::assertSame('abc', TStreamHelper::readLine($s, 4), 'Reads up to maxLength - 1 bytes.');
	}

	public function testReadLineOfMaximumOneReadsNothing()
	{
		$s = TStream::fromString("xy\n");
		self::assertSame('', TStreamHelper::readLine($s, 1), 'fgets() with a length of 1 reads no bytes.');
		self::assertSame(0, $s->tell(), 'Nothing is consumed.');
	}

	#[DataProvider('nonPositiveLineLengths')]
	public function testReadLineRejectsANonPositiveMaximum(int $length)
	{
		$s = TStream::fromString("xy\n");
		try {
			TStreamHelper::readLine($s, $length);
			self::fail('A maximum below 1 throws, as fgets() does.');
		} catch (\InvalidArgumentException $e) {
			self::assertSame(0, $s->tell(), 'Nothing is read.');
		}
	}

	public static function nonPositiveLineLengths(): array
	{
		return ['zero' => [0], 'minus one' => [-1], 'minimum' => [PHP_INT_MIN]];
	}

	public function testReadLineOnANonSeekableStreamDoesNotOvershoot()
	{
		$pump = new TPumpStream(function (int $n) {
			static $data = "line1\nline2\n";
			$chunk = substr($data, 0, $n);
			$data = substr($data, $n);
			return $chunk;
		});
		self::assertSame("line1\n", TStreamHelper::readLine($pump));
		self::assertSame("line2\n", TStreamHelper::readLine($pump), 'Byte-wise reads leave the next line intact.');
	}

	// ---- copyToString ---------------------------------------------------------

	public function testCopyToStringReadsAllAndSpansChunks()
	{
		$data = random_bytes(3 * TStreamHelper::CHUNK_SIZE + 123);
		self::assertSame($data, TStreamHelper::copyToString(TStream::fromString($data)));
	}

	public function testCopyToStringHonorsMaxLengthAndPosition()
	{
		$s = TStream::fromString('hello helper world');
		self::assertSame('hello', TStreamHelper::copyToString($s, 5));
		self::assertSame(' helper', TStreamHelper::copyToString($s, 7), 'The copy resumes at the stream position.');
		self::assertSame(' world', TStreamHelper::copyToString($s), 'Unbounded reads the remainder.');
	}

	// ---- copy/hash robustness -------------------------------------------------

	public function testCopyToStreamLoopsOverShortWrites()
	{
		// A destination accepting one byte per call; the copy must still land completely.
		$sink = '';
		$dest = new TFnStream([
			'isWritable' => fn () => true,
			'write' => function (string $bytes) use (&$sink) {
				$sink .= $bytes[0];
				return 1;
			},
		]);
		self::assertSame(6, TStreamHelper::copyToStream(TStream::fromString('abcdef'), $dest));
		self::assertSame('abcdef', $sink, 'Short writes are retried until the chunk lands.');
	}

	public function testCopyToStreamThrowsWhenTheDestinationStops()
	{
		$dest = new TFnStream([
			'isWritable' => fn () => true,
			'write' => fn () => 0,
		]);
		self::expectException(\RuntimeException::class);
		TStreamHelper::copyToStream(TStream::fromString('abc'), $dest);
	}

	public function testHashNonSeekableFromCurrentPosition()
	{
		$parts = ['alpha', 'beta', ''];
		$i = 0;
		$pump = new TPumpStream(function () use (&$parts, &$i) {
			return $parts[$i++] ?? '';
		});
		self::assertSame(hash('crc32b', 'alphabeta'), TStreamHelper::hash($pump, 'crc32b'), 'A non-seekable stream hashes from its current position.');
	}

	// ---- Issue #1690: null reads all that remains, a negative length throws ----

	public function testCopyToStringNullAndNoArgumentReadToTheEnd()
	{
		self::assertSame('0123456789ABCDEF', TStreamHelper::copyToString(TStream::fromString('0123456789ABCDEF')));
		self::assertSame('0123456789ABCDEF', TStreamHelper::copyToString(TStream::fromString('0123456789ABCDEF'), null));
		self::assertSame('', TStreamHelper::copyToString(TStream::fromString('0123456789ABCDEF'), 0));
	}

	public function testCopyToStreamNullAndNoArgumentCopyToTheEnd()
	{
		$dst = TStream::fromMemory();
		self::assertSame(16, TStreamHelper::copyToStream(TStream::fromString('0123456789ABCDEF'), $dst));
		self::assertSame(16, TStreamHelper::copyToStream(TStream::fromString('0123456789ABCDEF'), $dst, null));
		self::assertSame(0, TStreamHelper::copyToStream(TStream::fromString('0123456789ABCDEF'), $dst, 0));
		self::assertSame(32, $dst->getSize());
	}

	public static function negativeLengths(): array
	{
		return ['-1' => [-1], '-2' => [-2], 'PHP_INT_MIN' => [PHP_INT_MIN]];
	}

	#[DataProvider('negativeLengths')]
	public function testCopyToStringRejectsANegativeLength(int $length)
	{
		$src = TStream::fromString('0123456789ABCDEF');
		try {
			TStreamHelper::copyToString($src, $length);
			self::fail('A negative length must throw.');
		} catch (\InvalidArgumentException $e) {
			self::assertSame(0, $src->tell(), 'Nothing is read.');
		}
	}

	#[DataProvider('negativeLengths')]
	public function testCopyToStreamRejectsANegativeLength(int $length)
	{
		$src = TStream::fromString('0123456789ABCDEF');
		$dst = TStream::fromMemory();
		try {
			TStreamHelper::copyToStream($src, $dst, $length);
			self::fail('A negative length must throw.');
		} catch (\InvalidArgumentException $e) {
			self::assertSame(0, $src->tell(), 'Nothing is read.');
			self::assertSame(0, $dst->getSize(), 'Nothing is written.');
		}
	}

	#[DataProvider('negativeLengths')]
	public function testCopyRangeRejectsEveryNegativeLength(int $length)
	{
		self::expectException(\InvalidArgumentException::class);
		TStreamHelper::copyRange(TStream::fromString('0123456789ABCDEF'), 0, $length, TStream::fromMemory());
	}
}
