<?php

namespace Prado\Test\Unit\IO\Filter;

use Prado\IO\TStream;
use Prado\Test\Unit\Harness\IO\TTestFlushFailFilter;
use Prado\Test\Unit\PradoUnit;
use Prado\IO\Filter\TStreamFilterHandle;
use Prado\IO\Filter\TStreamFilter;

class TStreamFilterHandleTest extends \PHPUnit\Framework\TestCase
{
	public function testHandleRemovesSelfAndUntracksOwner()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertInstanceOf(TStreamFilterHandle::class, $handle);
		self::assertSame($s, $handle->getStream());
		self::assertSame('string.rot13', $handle->getName());
		self::assertTrue($handle->isActive());
		self::assertCount(1, $s->getFilters());

		self::assertTrue($handle->remove(), 'The handle removes its own filter.');
		self::assertFalse($handle->isActive());
		self::assertCount(0, $s->getFilters(), 'Removal untracks it on the owning stream.');
		self::assertFalse($handle->remove(), 'A second remove is a no-op.');
		$s->close();
	}

	public function testRemoveFilterDetachesAndUntracks()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertTrue($s->removeFilter($handle), 'removeFilter() detaches the filter.');
		self::assertCount(0, $s->getFilters(), 'and untracks it.');
		self::assertFalse($handle->isActive());
		$s->close();
	}

	public function testGetResourceExposesRawHandleUntilRemoved()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertTrue(is_resource($handle->getResource()));
		$handle->remove();
		self::assertNull($handle->getResource(), 'The raw resource is cleared after removal.');
		$s->close();
	}

	public function testStaticAppendWithTStreamSetsOwnerAndTracks()
	{
		// Passing a TStream (not its raw resource) yields an owned, tracked handle.
		$s = TStream::fromMemory();
		$handle = TStreamFilterHandleTestRot13::append($s, null, STREAM_FILTER_WRITE);
		self::assertInstanceOf(TStreamFilterHandle::class, $handle);
		self::assertSame($s, $handle->getStream(), 'A TStream argument sets the handle owner.');
		self::assertCount(1, $s->getFilters(), 'The handle is tracked on the stream.');
		$s->write('hi');
		$s->seek(0);
		self::assertSame('uv', $s->getContents());   // rot13('hi')
		$handle->remove();
		self::assertCount(0, $s->getFilters(), 'Removal untracks it on the stream.');
		$s->close();
	}

	public function testStaticPrependWithTStreamSetsOwner()
	{
		$s = TStream::fromMemory();
		$handle = TStreamFilterHandleTestRot13::prepend($s, null, STREAM_FILTER_WRITE);
		self::assertSame($s, $handle->getStream());
		self::assertCount(1, $s->getFilters());
		$s->close();
	}

	public function testGetFilterHandleByResourceNameOrHandle()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertSame($handle, $s->getFilterHandle($handle->getResource()), 'Finds the handle from its raw resource.');
		self::assertSame($handle, $s->getFilterHandle('string.rot13'), 'Finds the handle by name.');
		self::assertSame($handle, $s->getFilterHandle($handle), 'Finds the handle by itself.');
		self::assertNull($s->getFilterHandle('not-attached'));
		$s->close();
	}

	public function testForgetFilterByResourceUntracksWithoutDetaching()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$resource = $handle->getResource();
		$s->forgetFilter($resource);                 // untrack by raw resource
		self::assertCount(0, $s->getFilters(), 'forgetFilter by resource untracks the handle.');
		self::assertTrue(is_resource($resource), 'forgetFilter only untracks; the filter stays attached.');
		$s->close();
	}

	public function testForgetFilterIgnoresUnknownFilter()
	{
		$s = TStream::fromMemory();
		$other = TStream::fromMemory();
		$foreign = $other->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$s->forgetFilter($foreign);                  // a handle from another stream: ignored
		$s->forgetFilter('not-attached');            // an unknown name: ignored
		self::assertCount(1, $other->getFilters(), 'The other stream keeps its filter.');
		$s->close();
		$other->close();
	}

	public function testOwnerlessRemoveOfAFilterWhoseFlushFailsKeepsTheHandleActive()
	{
		TTestFlushFailFilter::registerOnce();
		$s = TStream::fromMemory();
		$handle = TTestFlushFailFilter::append($s->getResource(), null, STREAM_FILTER_WRITE);
		self::assertFalse($handle->remove(), 'PHP keeps a filter whose final flush fails.');
		self::assertTrue($handle->isActive(), 'The handle stays active.');
		$s->close();
	}

	public function testOwnerlessHandleFromStaticAppend()
	{
		TStreamFilterHandleTestRot13::registerOnce();
		$s = TStream::fromMemory();
		$handle = TStreamFilterHandleTestRot13::append($s->getResource(), null, STREAM_FILTER_WRITE);
		self::assertInstanceOf(TStreamFilterHandle::class, $handle);
		self::assertNull($handle->getStream(), 'A static-append handle has no owning stream.');
		$s->write('hello');
		$s->seek(0);
		self::assertSame('uryyb', $s->getContents());
		self::assertTrue($handle->remove());
		self::assertFalse($handle->isActive());
		self::assertFalse($handle->remove(), 'A second remove is a no-op.');
		$s->close();
	}

	public function testOwnerStreamDirectAccessors()
	{
		$s = TStream::fromMemory();
		$handle = new TStreamFilterHandle(null, 'prado.test.none');
		self::assertNull(PradoUnit::invoke($handle, 'getOwnerStreamDirect'));
		PradoUnit::invoke($handle, 'setOwnerStreamDirect', $s);
		self::assertSame($s, PradoUnit::invoke($handle, 'getOwnerStreamDirect'));
		self::assertSame($s, $handle->getStream());
		PradoUnit::invoke($handle, 'setOwnerStreamDirect', null);
		self::assertNull($handle->getStream());
		$s->close();
	}

	// ---- Issue #1743: a filter on both chains is removed from both ----

	public function testAppendWithNoModeRemovesTheReadAndTheWriteFilter()
	{
		$s = TStream::fromString('hello');
		$handle = $s->appendFilter('string.toupper');   // a plain name: STREAM_FILTER_ALL
		self::assertCount(2, $handle->getResources(), 'One filter on each chain.');
		$s->rewind();
		self::assertSame('HELLO', $s->getContents(), 'The read chain is filtered.');
		self::assertTrue($handle->remove());
		self::assertSame([], $s->getFilters());
		self::assertFalse($handle->isActive());
		self::assertSame([], $handle->getResources());
		$s->rewind();
		self::assertSame('hello', $s->getContents(), 'The read filter is removed.');
		$s->write(' world');
		$s->rewind();
		self::assertSame('hello world', $s->getContents(), 'The write filter is removed.');
		$s->close();
	}

	public function testPrependWithNoModeRemovesTheReadAndTheWriteFilter()
	{
		$s = TStream::fromString('hello');
		$handle = $s->prependFilter('string.toupper');
		self::assertCount(2, $handle->getResources());
		$s->rewind();
		$s->write('abc');
		$s->rewind();
		self::assertSame('ABCLO', $s->getContents(), 'Both chains are filtered.');
		self::assertTrue($s->removeFilter($handle));
		$s->rewind();
		self::assertSame('ABClo', $s->getContents(), 'The read filter is removed.');
		$s->write('xyz');
		$s->rewind();
		self::assertSame('ABCloxyz', $s->getContents(), 'The write filter is removed.');
		$s->close();
	}

	public function testRemoveFilterByEitherRawResourceRemovesBoth()
	{
		foreach ([0, 1] as $index) {
			$s = TStream::fromString('hello');
			$handle = $s->appendFilter('string.toupper', STREAM_FILTER_ALL);
			$resource = $handle->getResources()[$index];
			self::assertSame($handle, $s->getFilterHandle($resource), 'The handle is found by the resource on either chain.');
			self::assertTrue($s->removeFilter($resource));
			$s->rewind();
			$s->write('abc');
			$s->rewind();
			self::assertSame('abclo', $s->getContents(), 'Neither chain is filtered.');
			$s->close();
		}
	}

	public function testOneChainModeHoldsOneResource()
	{
		$s = TStream::fromString('hello');
		$read = $s->appendFilter('string.toupper', STREAM_FILTER_READ);
		self::assertCount(1, $read->getResources());
		self::assertSame($read->getResources()[0], $read->getResource());
		self::assertTrue($read->remove());
		$s->close();
	}

	public function testOwnerlessHandleWithNoModeRemovesBothFilters()
	{
		TStreamFilterHandleTestRot13::registerOnce();
		$s = TStream::fromString('hello');
		$handle = TStreamFilterHandleTestRot13::append($s->getResource());   // getDefaultMode(): STREAM_FILTER_ALL
		self::assertNull($handle->getStream());
		self::assertCount(2, $handle->getResources());
		$s->rewind();
		self::assertSame('uryyb', $s->getContents());
		self::assertTrue($handle->remove());
		self::assertFalse($handle->isActive());
		$s->rewind();
		$s->write('abc');
		$s->rewind();
		self::assertSame('abclo', $s->getContents(), 'Neither chain is filtered.');
		$s->close();
	}

	public function testAFlushFailureOnOneChainKeepsThatFilter()
	{
		TTestFlushFailFilter::registerOnce();
		$s = TStream::fromMemory();
		$handle = $s->appendFilter(TTestFlushFailFilter::getFilterName(), STREAM_FILTER_ALL);
		self::assertCount(2, $handle->getResources());
		self::assertFalse($handle->remove(), 'PHP keeps a filter whose final flush fails.');
		self::assertTrue($handle->isActive());
		self::assertSame([$handle], $s->getFilters(), 'The filter stays tracked.');
		$s->close();
	}


	public function testASecondChainThatRefusesRemovesTheFirstFilter()
	{
		TStreamFilterHandleTestSecondRefuses::registerOnce();
		$s = TStream::fromString('hello');
		foreach ([false, true] as $refuse) {
			TStreamFilterHandleTestSecondRefuses::$created = 0;
			TStreamFilterHandleTestSecondRefuses::$throw = $refuse;
			try {
				$result = $s->appendFilter(TStreamFilterHandleTestSecondRefuses::class, STREAM_FILTER_ALL);
				self::assertFalse($refuse, 'A refusal by exception is rethrown.');
				self::assertFalse($result, 'A refusal by false is not attached.');
			} catch (\DomainException $e) {
				self::assertTrue($refuse);
			}
			self::assertSame(2, TStreamFilterHandleTestSecondRefuses::$created, 'The write chain filter was refused.');
			self::assertSame([], $s->getFilters());
			$s->rewind();
			self::assertSame('hello', $s->getContents(), 'The read chain filter was removed.');
		}
		$s->close();
	}

}

/**
 * rot13 filter for exercising owner-less handles from the static append.
 */
class TStreamFilterHandleTestRot13 extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.handle.rot13';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = str_rot13($bucket->data);
		$bucket->datalen = strlen($bucket->data);
		return PSFS_PASS_ON;
	}
}

/**
 * rot13 filter whose second creation refuses, so a STREAM_FILTER_ALL attach fails on the
 * write chain after the read chain filter is attached.
 */
class TStreamFilterHandleTestSecondRefuses extends TStreamFilter
{
	/** @var int The number of filters created since the last reset. */
	public static int $created = 0;

	/** @var bool Whether the second creation throws, rather than returning false. */
	public static bool $throw = false;

	public static function getFilterName(): string
	{
		return 'prado.test.handle.secondrefuses';
	}

	protected function create(): bool
	{
		if (++self::$created < 2) {
			return true;
		}
		if (self::$throw) {
			throw new \DomainException('second filter refused');
		}
		return false;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = str_rot13($bucket->data);
		$bucket->datalen = strlen($bucket->data);
		return PSFS_PASS_ON;
	}
}
