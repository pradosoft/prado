<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\IO\Stream\TAppendStream;
use Prado\IO\Stream\TBufferStream;
use Prado\IO\Stream\TDroppingStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\Stream\TLazyOpenStream;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\TStream;

class TStreamSourcesTest extends \PHPUnit\Framework\TestCase
{
	// ---- TFnStream ----

	public function testFnStreamDelegatesAndDefaults()
	{
		$s = new TFnStream([
			'read' => fn (int $n) => substr('hello world', 0, $n),
			'eof' => fn () => false,
			'isReadable' => fn () => true,
		]);
		self::assertTrue($s->isReadable());
		self::assertFalse($s->isWritable());      // default
		self::assertSame('hello', $s->read(5));
		self::assertNull($s->getSize());          // observer default
		self::assertSame(0, $s->tell());          // observer default
		self::assertSame([], $s->getMetadata());  // observer default
		self::assertNull($s->getMetadata('uri'));
	}

	public function testFnStreamTransferMethodsThrowWithoutTheirClosure()
	{
		$s = new TFnStream([]);
		foreach (['seek' => fn () => $s->seek(0), 'write' => fn () => $s->write('x'), 'read' => fn () => $s->read(1), 'getContents' => fn () => $s->getContents()] as $method => $call) {
			try {
				$call();
				self::fail("{$method} without a closure must throw.");
			} catch (\RuntimeException $e) {
				self::assertStringContainsString($method, $e->getMessage());
			}
		}
	}

	public function testFnStreamRewindFallsBackToSeekZero()
	{
		$seeks = [];
		$s = new TFnStream(['seek' => function (int $offset, int $whence) use (&$seeks) {
			$seeks[] = [$offset, $whence];
		}]);
		$s->rewind();
		self::assertSame([[0, SEEK_SET]], $seeks, 'rewind without its closure calls seek(0).');

		$this->expectException(\RuntimeException::class);
		(new TFnStream([]))->rewind();   // neither rewind nor seek: the fallback throws
	}

	public function testFnStreamToStringSwallowsAClosureException()
	{
		$s = new TFnStream(['__toString' => function () {
			throw new \DomainException('boom');
		}]);
		self::assertSame('', (string) $s, 'PSR-7 forbids __toString to throw.');
	}

	public function testFnStreamRefusesUnserialization()
	{
		// A string callable is serializable, so a crafted payload could otherwise choose
		// what runs when the stream is used.
		$payload = serialize(new TFnStream(['read' => 'strtoupper']));
		$this->expectException(\LogicException::class);
		unserialize($payload);
	}

	// ---- TBufferStream ----

	public function testBufferStreamFifo()
	{
		$b = new TBufferStream();
		self::assertTrue($b->eof());
		self::assertSame(5, $b->write('hello'));
		$b->write(' world');
		self::assertSame(11, $b->getSize());
		self::assertSame('hel', $b->read(3));
		self::assertSame('lo wor', $b->read(6));
		self::assertSame('ld', $b->getContents());
		self::assertTrue($b->eof());
	}

	public function testBufferStreamNotSeekable()
	{
		$b = new TBufferStream();
		self::assertFalse($b->isSeekable());
		$this->expectException(\RuntimeException::class);
		$b->seek(0);
	}

	// ---- TPumpStream ----

	public function testPumpStreamProducesOnDemand()
	{
		$n = 0;
		$pump = new TPumpStream(function () use (&$n) {
			return $n++ < 3 ? "line{$n}\n" : '';
		});
		self::assertTrue($pump->isReadable());
		self::assertSame("line1\nline2\nline3\n", $pump->getContents());
		self::assertTrue($pump->eof());
	}

	public function testPumpStreamPartialRead()
	{
		$pump = new TPumpStream(fn (int $len) => str_repeat('a', $len), 100);
		self::assertSame(100, $pump->getSize());
		self::assertSame('aaaa', $pump->read(4));
		self::assertSame(4, $pump->tell());
	}

	public function testPumpStreamNotWritable()
	{
		$pump = new TPumpStream(fn () => '');
		$this->expectException(\RuntimeException::class);
		$pump->write('x');
	}

	public function testPumpStreamBuffersOverDelivery()
	{
		$calls = 0;
		$pump = new TPumpStream(function () use (&$calls) {
			$calls++;
			return 'abcdefghij';   // ten bytes however few were asked for
		});
		self::assertSame('abc', $pump->read(3));
		self::assertSame('def', $pump->read(3));
		self::assertSame(1, $calls, 'The second read serves from the buffered surplus.');
		self::assertSame(6, $pump->tell());
	}

	public function testPumpStreamExhaustionKeepsTheStreamReadable()
	{
		$pump = new TPumpStream(fn () => '');
		self::assertSame('', $pump->read(10));
		self::assertTrue($pump->eof());
		self::assertTrue($pump->isReadable(), 'An exhausted source is end of stream, and the stream stays usable.');
		self::assertSame('', $pump->read(10), 'Reading at end of stream returns "" and does not throw.');
	}

	public function testPumpStreamDetachedIsUnusable()
	{
		$pump = new TPumpStream(fn () => 'data', 100);
		$pump->close();
		self::assertFalse($pump->isReadable());
		self::assertTrue($pump->eof());
		self::assertNull($pump->getSize(), 'The declared size is gone once detached.');
		self::assertSame('', (string) $pump, '__toString on a detached pump yields "" without throwing.');
		$this->expectException(\RuntimeException::class);
		$pump->read(1);
	}

	public function testPumpStreamToStringSwallowsASourceException()
	{
		$pump = new TPumpStream(function () {
			throw new \DomainException('source failure');
		});
		self::assertSame('', (string) $pump, 'PSR-7 forbids __toString to throw.');
	}

	public function testPumpStreamReadZeroReturnsEmptyWithoutPumping()
	{
		$calls = 0;
		$pump = new TPumpStream(function () use (&$calls) {
			$calls++;
			return 'x';
		});
		self::assertSame('', $pump->read(0));
		self::assertSame(0, $calls, 'A zero-length read never invokes the source.');
	}

	// ---- TAppendStream ----

	public function testAppendStreamConcatenates()
	{
		$a = new TAppendStream([TStream::fromString('HEAD'), TStream::fromString('BODY')]);
		self::assertSame('HEADBODY', (string) $a);
		self::assertSame(8, $a->getSize());
	}

	public function testAppendStreamReadAcrossParts()
	{
		$a = new TAppendStream([TStream::fromString('abc'), TStream::fromString('def')]);
		self::assertSame('abcde', $a->read(5));
		self::assertSame('f', $a->read(5));
		self::assertTrue($a->eof());
	}

	public function testAppendStreamSeekRewinds()
	{
		$a = new TAppendStream([TStream::fromString('12'), TStream::fromString('34')]);
		self::assertSame('1234', $a->getContents());
		$a->rewind();
		self::assertSame('1234', $a->getContents());
	}

	public function testAppendStreamClosedIsUnusable()
	{
		$all = new TAppendStream([TStream::fromString('HEAD'), TStream::fromString('BODY')]);
		$all->close();
		self::assertFalse($all->isReadable());
		self::assertTrue($all->eof());
		self::assertNull($all->getSize(), 'A closed sequence has no size.');
		self::assertSame('', (string) $all, '__toString on a closed sequence yields "" without throwing.');
		$this->expectException(\RuntimeException::class);
		$all->read(1);
	}

	public function testAppendStreamToStringSwallowsAReadFailure()
	{
		$failing = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => false,
			'read' => function () {
				throw new \DomainException('part failure');
			},
		]);
		$all = new TAppendStream([$failing]);
		self::assertSame('', (string) $all, 'PSR-7 forbids __toString to throw.');
	}

	public function testAppendStreamRejectsUnreadable()
	{
		$unreadable = TStream::fromFile('php://output', 'w');
		$a = new TAppendStream();
		$this->expectException(\InvalidArgumentException::class);
		$a->add($unreadable);
	}

	// ---- TDroppingStream ----

	public function testDroppingStreamCapsWrites()
	{
		$d = new TDroppingStream(TStream::fromMemory(), 8);
		self::assertSame(5, $d->write('hello'));
		self::assertSame(3, $d->write('world'));   // only 3 of 5 fit
		self::assertSame(0, $d->write('!!!'));      // full
		$d->seek(0);
		self::assertSame('hellowor', $d->getContents());
	}

	// ---- TLazyOpenStream ----

	public function testLazyOpenCloseWithoutUseNeverRunsTheFactory()
	{
		$calls = 0;
		$lazy = new TLazyOpenStream(function () use (&$calls) {
			$calls++;
			return TStream::fromString('opened');
		});
		$lazy->close();
		self::assertNull($lazy->detach());
		self::assertSame(0, $calls, 'Disposing of an unused lazy stream does not open it.');
		self::assertFalse($lazy->isOpened());
	}

	public function testLazyOpenRefusesUnserialization()
	{
		$payload = serialize(new TLazyOpenStream('rand'));   // a string callable is serializable
		$this->expectException(\LogicException::class);
		unserialize($payload);
	}

	public function testPumpStreamRefusesUnserialization()
	{
		$payload = serialize(new TPumpStream('strtoupper'));   // a string callable is serializable
		$this->expectException(\LogicException::class);
		unserialize($payload);
	}

	public function testLazyOpenStreamDefersUntilUse()
	{
		$opened = 0;
		$lazy = new TLazyOpenStream(function () use (&$opened) {
			$opened++;
			return TStream::fromString('lazy data');
		});
		self::assertFalse($lazy->isOpened());
		self::assertSame(0, $opened);
		self::assertSame('lazy data', $lazy->getContents());
		self::assertTrue($lazy->isOpened());
		self::assertSame(1, $opened);
		$lazy->seek(0);
		self::assertSame('lazy data', $lazy->getContents());
		self::assertSame(1, $opened);   // opened only once
	}

	// ---- TFnStream lifecycle and rewind ----

	public function testFnStreamCloseAndDetachDelegate()
	{
		$calls = [];
		$resource = fopen('php://memory', 'r');
		$s = new TFnStream([
			'close' => function () use (&$calls) {
				$calls[] = 'close';
			},
			'detach' => function () use (&$calls, $resource) {
				$calls[] = 'detach';
				return $resource;
			},
		]);
		$s->close();
		self::assertSame($resource, $s->detach());
		self::assertSame(['close', 'detach'], $calls);
		fclose($resource);
		$bare = new TFnStream([]);
		$bare->close();
		self::assertNull($bare->detach(), 'Without closures, close is a no-op and detach returns null.');
	}

	public function testFnStreamRewindUsesItsClosure()
	{
		$calls = [];
		$s = new TFnStream([
			'rewind' => function () use (&$calls) {
				$calls[] = 'rewind';
			},
			'seek' => function () use (&$calls) {
				$calls[] = 'seek';
			},
		]);
		$s->rewind();
		self::assertSame(['rewind'], $calls, 'The rewind closure runs instead of seek(0).');
	}

	// ---- TPumpStream unsupported operations ----

	public function testPumpStreamUnsupportedOperations()
	{
		$pump = new TPumpStream(fn () => '');
		self::assertFalse($pump->isWritable());
		self::assertFalse($pump->isSeekable());
		self::assertSame([], $pump->getMetadata());
		self::assertNull($pump->getMetadata('uri'));
		foreach (['seek' => fn () => $pump->seek(0), 'rewind' => fn () => $pump->rewind()] as $method => $call) {
			try {
				$call();
				self::fail("{$method} throws on a pump stream.");
			} catch (\RuntimeException $e) {
				self::assertStringContainsString('TPumpStream', $e->getMessage());
			}
		}
	}

	public function testPumpStreamGetContentsOfADetachedStreamThrows()
	{
		$pump = new TPumpStream(fn () => 'x');
		$pump->detach();
		$this->expectException(\RuntimeException::class);
		$pump->getContents();
	}

	public function testPumpStreamTreatsNullAndFalseAsTheEnd()
	{
		foreach ([null, false] as $end) {
			$parts = ['ab', $end, 'never'];
			$pump = new TPumpStream(function () use (&$parts) {
				return array_shift($parts);
			});
			self::assertSame('ab', $pump->getContents());
			self::assertTrue($pump->eof());
		}
	}

	// ---- TAppendStream accessors and limits ----

	public function testAppendStreamAccessorsAndUnsupportedOperations()
	{
		$a = TStream::fromString('abc');
		$b = TStream::fromString('de');
		$all = new TAppendStream([$a, $b]);
		self::assertSame([$a, $b], $all->getStreams());
		self::assertTrue($all->isSeekable());
		self::assertFalse($all->isWritable());
		self::assertSame([], $all->getMetadata());
		self::assertNull($all->getMetadata('uri'));
		self::assertSame('ab', $all->read(2));
		self::assertSame(2, $all->tell());
		self::assertFalse($all->eof(), 'The first of two parts is not the end.');
		try {
			$all->write('x');
			self::fail('An append stream is not writable.');
		} catch (\RuntimeException $e) {
			self::assertStringContainsString('write', $e->getMessage());
		}
		foreach ([[1, SEEK_SET], [0, SEEK_CUR], [0, SEEK_END]] as [$offset, $whence]) {
			try {
				$all->seek($offset, $whence);
				self::fail('Only a seek to the start is supported.');
			} catch (\RuntimeException $e) {
				self::assertSame(2, $all->tell(), 'The position is unchanged.');
			}
		}
	}

	public function testAppendStreamWithANonSeekablePart()
	{
		$all = new TAppendStream([TStream::fromString('ab'), new TPumpStream(fn () => '')]);
		self::assertFalse($all->isSeekable());
		self::assertNull($all->getSize(), 'A part of unknown size makes the total unknown.');
		self::assertSame('ab', (string) $all, '__toString reads from the current position without rewinding.');
		$this->expectException(\RuntimeException::class);
		$all->rewind();
	}

	public function testAppendStreamEmptyAndZeroLengthReads()
	{
		$empty = new TAppendStream();
		self::assertSame([], $empty->getStreams());
		self::assertTrue($empty->eof());
		self::assertSame(0, $empty->getSize());
		self::assertSame('', $empty->read(4));
		self::assertSame('', $empty->getContents());
		$all = new TAppendStream([TStream::fromString(''), TStream::fromString('xy')]);
		self::assertSame('', $all->read(0));
		self::assertSame('xy', $all->read(4), 'An empty part is skipped.');
	}

	public function testAppendStreamDetachEndsTheSequence()
	{
		$a = TStream::fromString('abc');
		$all = new TAppendStream([$a]);
		self::assertNull($all->detach());
		self::assertNull($a->detach(), 'The part was detached.');
		self::assertFalse($all->isReadable());
		self::assertSame([], $all->getStreams());
		self::assertSame(0, $all->tell());
		$this->expectException(\RuntimeException::class);
		$all->getContents();
	}

	// ---- TLazyOpenStream after opening ----

	public function testLazyOpenCloseAndDetachAfterUse()
	{
		$inner = TStream::fromString('opened');
		$lazy = new TLazyOpenStream(fn () => $inner);
		self::assertSame('op', $lazy->read(2));
		$resource = $lazy->detach();
		self::assertIsResource($resource, 'Detaching an opened stream returns the inner resource.');
		fclose($resource);

		$closing = TStream::fromString('opened');
		$lazy = new TLazyOpenStream(fn () => $closing);
		$lazy->read(1);
		$lazy->close();
		self::assertFalse($closing->isReadable(), 'Closing an opened stream closes the inner stream.');
	}

	public function testAppendStreamOfEmptyOrUnsizedSingleParts()
	{
		$all = new TAppendStream([TStream::fromString('')]);
		self::assertSame('', $all->read(5), 'The only part is empty.');
		self::assertTrue($all->eof());
		self::assertNull((new TAppendStream([new TPumpStream(fn () => '')]))->getSize());
		$empty = new TAppendStream();
		$empty->rewind();
		self::assertSame(0, $empty->tell());
		$empty->close();
		self::assertNull((new TAppendStream())->detach());
	}

	/**
	 * Returns a readable part over $data that gives at most $step bytes a read and gives ''
	 * on each read whose number is in $emptyReads, without having ended.
	 */
	private function stallingPart(string $data, int $step, array $emptyReads): TFnStream
	{
		$at = 0;
		$reads = 0;
		return new TFnStream([
			'isReadable' => fn () => true,
			'isSeekable' => fn () => false,
			'getSize' => fn () => strlen($data),
			'eof' => function () use ($data, &$at) {
				return $at >= strlen($data);
			},
			'read' => function (int $length) use ($data, $step, $emptyReads, &$at, &$reads) {
				if (in_array(++$reads, $emptyReads, true)) {
					return '';
				}
				$chunk = substr($data, $at, min($length, $step));
				$at += strlen($chunk);
				return $chunk;
			},
		]);
	}

	public function testAppendStreamKeepsAPartThatReturnsEmptyBeforeItsEnd()
	{
		$first = str_repeat('A', 1000);
		$second = str_repeat('B', 1000);
		$all = new TAppendStream([$this->stallingPart($first, 400, [2]), TStream::fromString($second)]);
		$out = '';
		$emptyReads = 0;
		while (!$all->eof()) {
			$chunk = $all->read(8192);
			$emptyReads += $chunk === '' ? 1 : 0;
			$out .= $chunk;
			self::assertLessThan(10, $emptyReads, 'The read loop ends.');
		}
		self::assertSame($first . $second, $out, 'Every byte of every part is read, in order.');
		self::assertSame(2000, $all->tell());
	}

	public function testAppendStreamReadReturnsTheGatheredBytesWhenAPartHasNothingYet()
	{
		$all = new TAppendStream([TStream::fromString('ab'), $this->stallingPart('cdef', 4, [1, 2]), TStream::fromString('gh')]);
		self::assertSame('ab', $all->read(10), 'The read stops at the part that has nothing yet.');
		self::assertFalse($all->eof());
		self::assertSame('', $all->read(10), 'The part still has nothing.');
		self::assertSame(2, $all->tell());
		self::assertFalse($all->eof());
		self::assertSame('cdefgh', $all->read(10), 'The part is read to its end, then the next part.');
		self::assertTrue($all->eof());
	}

	public function testAppendStreamGetContentsEndsAtAnEmptyReadAndResumes()
	{
		$all = new TAppendStream([TStream::fromString('ab'), $this->stallingPart('cdef', 2, [2, 3]), TStream::fromString('gh')]);
		self::assertSame('abcd', $all->getContents(), 'The contents end at a read that gives nothing.');
		self::assertFalse($all->eof());
		self::assertSame('efgh', $all->getContents());
		self::assertTrue($all->eof());
	}

	public function testAppendStreamGetContentsOfAPartThatNeverEndsReturns()
	{
		$stalled = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => false,
			'read' => fn (int $length) => '',
		]);
		$all = new TAppendStream([TStream::fromString('ab'), $stalled, TStream::fromString('cd')]);
		self::assertSame('ab', $all->getContents());
		self::assertFalse($all->eof(), 'The stalled part is not skipped.');
		self::assertSame('', $all->getContents());
		self::assertSame(2, $all->tell());
	}

	public function testPumpStreamGetContentsAtTheEnd()
	{
		$pump = new TPumpStream(fn () => '');
		$pump->read(1);
		self::assertSame('', $pump->getContents());
	}
}
