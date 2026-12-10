<?php

namespace Prado\Test\Unit\IO\Stream;

use Prado\IO\Stream\TCachingStream;
use Prado\IO\Stream\TFnStream;
use Prado\IO\Stream\TStreamDecorator;
use Prado\IO\TStream;
use Prado\Test\Unit\Harness\IO\TTestIOHelper;
use Psr\Http\Message\StreamInterface;

/**
 * A minimal forward-only, non-seekable source over an in-memory string.
 */
class TNonSeekableSource implements StreamInterface
{
	private string $_data;
	private int $_pos = 0;

	public function __construct(string $data)
	{
		$this->_data = $data;
	}

	public function read(int $length): string
	{
		$chunk = substr($this->_data, $this->_pos, $length);
		$this->_pos += strlen($chunk);
		return $chunk;
	}

	public function eof(): bool
	{
		return $this->_pos >= strlen($this->_data);
	}

	public function getSize(): ?int
	{
		return strlen($this->_data);
	}

	public function tell(): int
	{
		return $this->_pos;
	}

	public function isSeekable(): bool
	{
		return false;
	}

	public function seek(int $offset, int $whence = SEEK_SET): void
	{
		throw new \RuntimeException('not seekable');
	}

	public function rewind(): void
	{
		throw new \RuntimeException('not seekable');
	}

	public function isReadable(): bool
	{
		return true;
	}

	public function isWritable(): bool
	{
		return false;
	}

	public function write(string $string): int
	{
		throw new \RuntimeException('not writable');
	}

	public function getContents(): string
	{
		$rest = substr($this->_data, $this->_pos);
		$this->_pos = strlen($this->_data);
		return $rest;
	}

	public function close(): void
	{
	}

	public function detach()
	{
		return null;
	}

	public function getMetadata(?string $key = null): mixed
	{
		return $key === null ? [] : null;
	}

	public function __toString(): string
	{
		return $this->_data;
	}
}

class TCachingStreamTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TTestIOHelper::removeTempFiles();
	}

	/**
	 * @param string $data The bytes of the source.
	 * @return TCachingStream A cache over a non-seekable source that does not know its size.
	 */
	private function cachingUnknownSize(string $data = '0123456789ABCDEF'): TCachingStream
	{
		return new TCachingStream(new class (TStream::fromString($data)) extends TStreamDecorator {
			public function getSize(): ?int
			{
				return null;
			}

			public function isSeekable(): bool
			{
				return false;
			}
		});
	}

	private function caching(string $data = 'abcdefghij'): TCachingStream
	{
		return new TCachingStream(new TNonSeekableSource($data));
	}

	public function testReadThenRewind()
	{
		$s = $this->caching();
		self::assertSame('abcde', $s->read(5));
		$s->rewind();
		self::assertSame('abc', $s->read(3));
	}

	public function testSeekBackwardServedFromCache()
	{
		$s = $this->caching();
		$s->read(8);
		$s->seek(2);
		self::assertSame('cdef', $s->read(4));
	}

	public function testSeekForwardPastCacheFills()
	{
		$s = $this->caching();
		self::assertSame('ab', $s->read(2));
		$s->seek(6);                      // jump ahead of the cache
		self::assertSame('ghij', $s->read(10));
		self::assertTrue($s->eof());
	}

	public function testSeekEndUsesSourceSize()
	{
		$s = $this->caching();
		$s->seek(-3, SEEK_END);
		self::assertSame('hij', $s->read(3));
	}

	public function testIsSeekableTrueOverNonSeekableSource()
	{
		$s = $this->caching();
		self::assertTrue($s->isSeekable());
		self::assertFalse($s->getRemote()->isSeekable());
	}

	public function testToStringReadsAll()
	{
		$s = $this->caching('hello world');
		self::assertSame('hello world', (string) $s);
	}

	public function testIsReadOnly()
	{
		$s = $this->caching();
		self::assertFalse($s->isWritable(), 'A write would desynchronize the cache from the source.');
		$this->expectException(\RuntimeException::class);
		$s->write('x');
	}

	public function testCloseReleasesTheSource()
	{
		$remote = new class ('abc') extends TNonSeekableSource {
			public bool $closed = false;

			public function close(): void
			{
				$this->closed = true;
			}
		};
		$s = new TCachingStream($remote);
		$s->close();
		self::assertTrue($remote->closed, 'Closing the caching stream closes the source too.');
	}

	public function testSeekPastTheEndClampsToTheCachedEnd()
	{
		$s = $this->caching('abcdefghij');
		$s->seek(50);
		self::assertSame(10, $s->tell(), 'A seek past the source clamps to the last byte cached.');
		self::assertTrue($s->eof());
	}

	public function testGetSizeReflectsSource()
	{
		$s = $this->caching('abcdefghij');
		self::assertSame(10, $s->getSize());
	}

	// ---- Issue #1692: getSize() reports a size only when it is known ----

	public function testGetSizeIsNullUntilASourceOfUnknownSizeEnds()
	{
		$c = $this->cachingUnknownSize();
		self::assertNull($c->getSize(), 'Nothing is known before a read.');
		self::assertSame(0, $c->getCachedSize());
		self::assertSame('0123', $c->read(4));
		self::assertNull($c->getSize(), 'A partial read does not give the size.');
		self::assertSame(4, $c->getCachedSize());
		self::assertSame('456789ABCDEF', $c->getContents());
		self::assertSame(16, $c->getSize(), 'The source has ended, so the cache holds it all.');
		self::assertSame(16, $c->getCachedSize());
		$c->rewind();
		self::assertSame(16, $c->getSize(), 'The size stays known after a seek back.');
	}

	public function testGetSizeIsKnownAfterASeekToTheEndOfASourceOfUnknownSize()
	{
		$c = $this->cachingUnknownSize();
		$c->seek(0, SEEK_END);
		self::assertSame(16, $c->tell());
		self::assertSame(16, $c->getSize());
	}

	public function testGetSizeOfAnEmptySourceOfUnknownSize()
	{
		$c = $this->cachingUnknownSize('');
		self::assertNull($c->getSize());
		self::assertSame('', $c->getContents());
		self::assertSame(0, $c->getSize());
	}

	public function testGetSizeIsTheSourceSizeThroughout()
	{
		$c = $this->caching('abcdefghij');
		self::assertSame(10, $c->getSize());
		self::assertSame(0, $c->getCachedSize());
		$c->read(4);
		self::assertSame(10, $c->getSize());
		self::assertSame(4, $c->getCachedSize());
		$c->getContents();
		self::assertSame(10, $c->getSize());
		self::assertSame(10, $c->getCachedSize());
	}

	public function testGetSizeOverAPipeIsNullUntilThePipeEnds()
	{
		$pipe = TTestIOHelper::pipeResource('0123456789ABCDEF');
		$c = new TCachingStream(TStream::fromResource($pipe, false));
		self::assertNull($c->getSize());
		self::assertSame('0123', $c->read(4));
		self::assertNull($c->getSize());
		self::assertSame('456789ABCDEF', $c->getContents());
		self::assertSame(16, $c->getSize());
		$c->close();
		TTestIOHelper::closeAny($pipe);
	}

	public function testReadOfAHugeLengthReturnsTheShortRead()
	{
		$c = new TCachingStream(TStream::fromString(str_repeat('x', 64)));
		self::assertSame(str_repeat('x', 64), $c->read(0x7FFFFFF0), 'The cache and the source each read one chunk at most.');
		$c->rewind();
		self::assertSame(str_repeat('x', 64), $c->read(0x7FFFFFF0), 'The second read is served from the cache.');
		$c->close();
	}

	/**
	 * A short read from inside the cache returns short; the source is read only at the
	 * cache's end, so its bytes are appended there and never written over cached bytes.
	 */
	public function testAShortReadInsideTheCacheLeavesTheSourceUnread()
	{
		$chunk = TStream::READ_CHUNK_SIZE;
		$data = random_bytes(3 * $chunk);
		$c = new TCachingStream(new TNonSeekableSource($data));
		$c->seek(2 * $chunk);
		self::assertSame(2 * $chunk, $c->getCachedSize());
		$c->rewind();
		self::assertSame(md5(substr($data, 0, $chunk)), md5($c->read(2 * $chunk)), 'The cache returns one chunk.');
		self::assertSame(2 * $chunk, $c->getCachedSize(), 'The source was not read.');
		self::assertSame(md5(substr($data, $chunk)), md5($c->getContents()));
		$c->rewind();
		self::assertSame(md5($data), md5($c->getContents()), 'The cache holds the source in order.');
	}

	public function testSeekFromTheCurrentPosition()
	{
		$s = $this->caching();
		$s->read(2);
		$s->seek(3, SEEK_CUR);
		self::assertSame('fg', $s->read(2));
	}

	public function testSeekWithAnInvalidWhenceThrows()
	{
		$s = $this->caching();
		$this->expectException(\RuntimeException::class);
		$s->seek(0, 99);
	}

	public function testSeekStopsWhenAStalledSourceHasNoBytes()
	{
		$detached = 0;
		$remote = new TFnStream([
			'isReadable' => fn () => true,
			'eof' => fn () => false,
			'read' => fn (int $length) => '',
			'detach' => function () use (&$detached) {
				$detached++;
				return null;
			},
		]);
		$s = new TCachingStream($remote);
		$s->seek(5);
		self::assertSame(0, $s->tell(), 'A seek ahead stops at the cached end when the source has no bytes.');
		$s->seek(0, SEEK_END);
		self::assertSame(0, $s->tell(), 'A seek to the end stops at the cached end when the source has no bytes.');
		self::assertIsResource($s->detach(), 'Detach returns the cache resource.');
		self::assertSame(1, $detached, 'Detach detaches the source too.');
	}

	public function testSeekToTheEndOfAnEndedSourceIsTheCachedEnd()
	{
		$s = $this->caching('abc');
		self::assertSame('abc', $s->read(3));
		self::assertTrue($s->getRemote()->eof());
		$s->seek(0, SEEK_END);
		self::assertSame(3, $s->tell());
	}
}
