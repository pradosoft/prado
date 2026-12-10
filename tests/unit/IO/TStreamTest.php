<?php

namespace Prado\Test\Unit\IO;

use Prado\Exceptions\TIOException;
use Prado\Exceptions\TPhpErrorException;
use Prado\IO\Filter\TStreamFilter;
use Prado\IO\TMemoryStream;
use Prado\IO\TStream;
use Prado\IO\TTempStream;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Psr\Http\Message\StreamInterface;
use Prado\Test\Unit\Harness\IO\TTestFlushFailFilter;
use Prado\Test\Unit\Harness\IO\TTestIOEventLog;
use Prado\Test\Unit\Harness\IO\TTestIOHelper;
use Prado\Test\Unit\Harness\IO\TTestStream;
use Prado\Test\Unit\Harness\Util\TTestNullDynamicBehavior;

/**
 * Unit tests for {@see \Prado\IO\TStream}, the PSR-7 byte-stream wrapper.
 *
 * Built on the IO harness: {@see TTestIOHelper} opens resources/streams (including a
 * non-seekable pipe) and scratch state, and {@see TTestIOEventLog} records the onSeek /
 * onEndOfFile events.  The named-constructor and coercion tests call {@see TStream}
 * directly, since those factories are themselves under test.
 */
class TStreamTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TTestIOHelper::removeTempFiles();
	}

	public function testImplementsPsr7()
	{
		$s = TStream::fromMemory();
		self::assertInstanceOf(StreamInterface::class, $s);
		$s->close();
	}

	public function testFromStringContentsAndToString()
	{
		$s = TStream::fromString('hello world');
		self::assertSame(11, $s->getSize());
		self::assertSame('hello world', (string) $s);   // __toString rewinds
		self::assertSame('hello world', (string) $s);   // repeatable
		$s->close();
	}

	public function testReadWriteTellSeekEof()
	{
		$s = TStream::fromMemory();
		self::assertSame(5, $s->write('abcde'));
		self::assertSame(5, $s->tell());
		$s->seek(0);
		self::assertSame(0, $s->tell());
		self::assertSame('ab', $s->read(2));
		self::assertSame('cde', $s->getContents());
		self::assertSame('', $s->read(4));
		self::assertTrue($s->eof());
		$s->close();
	}

	public function testCapabilities()
	{
		$r = TStream::fromFile('php://temp', 'rb');
		self::assertTrue($r->isReadable());
		self::assertFalse($r->isWritable());
		self::assertTrue($r->isSeekable());
		$r->close();

		$rw = TStream::fromMemory('r+b');
		self::assertTrue($rw->isReadable());
		self::assertTrue($rw->isWritable());
		$rw->close();
	}

	public function testWriteToReadOnlyThrows()
	{
		$s = TStream::fromFile('php://temp', 'rb');
		self::expectException(\RuntimeException::class);
		try {
			$s->write('x');
		} finally {
			$s->close();
		}
	}

	/**
	 * A length past the end allocates no more than one read chunk: `fread()` allocates the
	 * length it is given, so 0x7FFFFFF0 bytes is past the test run's 1G memory limit.
	 */
	public function testReadOfAHugeLengthReturnsTheShortRead()
	{
		$s = TStream::fromString(str_repeat('x', 64));
		self::assertSame(str_repeat('x', 64), $s->read(0x7FFFFFF0));
		self::assertSame('', $s->read(0x7FFFFFF0));
		$s->close();
	}

	public function testReadReturnsAtMostOneChunk()
	{
		$data = random_bytes(TStream::READ_CHUNK_SIZE + 100);
		$s = TStream::fromString($data);
		self::assertSame(substr($data, 0, TStream::READ_CHUNK_SIZE), $s->read(strlen($data)), 'A read stops at READ_CHUNK_SIZE.');
		self::assertSame(substr($data, TStream::READ_CHUNK_SIZE), $s->read(strlen($data)));
		$s->close();
	}

	public function testReadFromWriteOnlyThrows()
	{
		// php://output is write-only
		$s = TStream::fromFile('php://output', 'wb');
		self::assertFalse($s->isReadable());
		self::expectException(\RuntimeException::class);
		$s->read(1);
	}

	public function testNegativeLengthThrows()
	{
		$s = TStream::fromString('abc');
		self::expectException(\RuntimeException::class);
		try {
			$s->read(-1);
		} finally {
			$s->close();
		}
	}

	public function testZeroLengthReadReturnsEmpty()
	{
		$s = TStream::fromString('abc');
		self::assertSame('', $s->read(0));
		$s->close();
	}

	public function testGetSizeInvalidatedOnWrite()
	{
		$s = TStream::fromString('abc');
		self::assertSame(3, $s->getSize());
		$s->seek(0, SEEK_END);
		$s->write('de');
		self::assertSame(5, $s->getSize());
		$s->close();
	}

	public function testFromFileFailureThrows()
	{
		self::expectException(TIOException::class);
		TStream::fromFile('/no/such/path/really/nope.txt', 'rb');
	}

	public function testFromResource()
	{
		$res = TTestIOHelper::dataResource('xyz');
		$s = TStream::fromResource($res, false);
		self::assertFalse($s->getOwnsResource());
		$s->seek(0);
		self::assertSame('xyz', $s->getContents());
		$s->close();
		self::assertTrue(is_resource($res), 'Borrowed resource stays open after close.');
		TTestIOHelper::closeAny($res);
	}

	public function testForCoercion()
	{
		$fromString = TStream::for('data');
		self::assertInstanceOf(StreamInterface::class, $fromString);
		self::assertSame('data', (string) $fromString);

		$already = TStream::fromMemory();
		self::assertSame($already, TStream::for($already), 'StreamInterface returned as-is.');
		$already->close();

		$res = TTestIOHelper::tempResource();
		$fromRes = TStream::for($res);
		self::assertInstanceOf(StreamInterface::class, $fromRes);
		$fromRes->close();
		TTestIOHelper::closeAny($res);

		$empty = TStream::for(null);
		self::assertSame(0, $empty->getSize());
		$empty->close();
	}

	public function testDetachLeavesResourceAndDisablesOps()
	{
		$s = TStream::fromString('abc');
		$res = $s->detach();
		self::assertTrue(is_resource($res));
		self::assertFalse($s->isReadable());
		self::assertFalse($s->isWritable());
		self::assertFalse($s->isSeekable());
		TTestIOHelper::closeAny($res);
	}

	public function testFilters()
	{
		self::assertTrue(TStream::filterExists('string.rot13'));
		self::assertContains('string.rot13', TStream::getAvailableFilters());

		$s = TStream::fromMemory();
		$filter = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertNotFalse($filter);
		self::assertCount(1, $s->getFilters());
		$s->write('hello');
		$s->seek(0);
		self::assertSame('uryyb', $s->getContents()); // rot13('hello')
		self::assertTrue($s->removeFilter($filter));
		self::assertCount(0, $s->getFilters());
		$s->close();
	}

	public function testDyReadBehaviorIntercepts()
	{
		$s = TStream::fromString('hello');
		$s->attachBehavior('upper', new TUpperReadBehavior());
		self::assertSame('HELLO', $s->read(5));
		$s->close();
	}

	public function testSerializationZapsResource()
	{
		$s = TStream::fromString('persisted');
		$data = serialize($s);              // must not fatal on the resource handle
		$revived = unserialize($data);
		self::assertInstanceOf(TStream::class, $revived);
		self::assertFalse($revived->isOpen(), 'Revived stream has no live handle.');
		self::assertFalse($revived->isReadable());
		self::assertNull($revived->getSize());
		$s->close();
	}

	public function testCloneIsNonOwningView()
	{
		$s = TStream::fromString('abc');
		$copy = clone $s;
		self::assertFalse($copy->getOwnsResource(), 'Clone must not own the shared handle.');
		self::assertSame([], $copy->getFilters(), 'Clone does not inherit filter handles.');
		// Closing the non-owning clone must leave the original usable.
		$copy->close();
		$s->seek(0);
		self::assertSame('abc', $s->getContents());
		$s->close();
	}

	public function testEofEvent()
	{
		$s = TStream::fromString('ab');
		$log = (new TTestIOEventLog())->listenTo($s, ['onEndOfFile']);
		$s->read(2);          // consumes all
		self::assertSame(0, $log->countOf('onEndOfFile'), 'No EOF until a read past the end.');
		$s->read(2);          // now at EOF, returns ''
		self::assertSame(1, $log->countOf('onEndOfFile'));
		$s->close();
	}

	public function testFromMemoryAndFromTemp()
	{
		$m = TStream::fromMemory();
		self::assertSame('php://memory', $m->getURI());
		self::assertTrue($m->isReadable() && $m->isWritable() && $m->isSeekable());
		$m->close();

		$t = TStream::fromTemp(1024);
		$t->write('temp');
		$t->seek(0);
		self::assertSame('temp', $t->getContents());
		$t->close();
	}

	public function testFromResourceOwnsTrueClosesOnClose()
	{
		$res = TTestIOHelper::tempResource();
		$s = TStream::fromResource($res, true);
		self::assertTrue($s->getOwnsResource());
		$s->close();
		self::assertFalse(is_resource($res), 'owns=true closes the resource.');
	}

	public function testGetSizeNullWhenClosed()
	{
		$s = TStream::fromString('abc');
		$s->close();
		self::assertNull($s->getSize());
	}

	public function testTellThrowsWhenDetached()
	{
		$s = TStream::fromString('abc');
		$s->detach();
		self::expectException(\RuntimeException::class);
		$s->tell();
	}

	public function testGetContentsThrowsWhenNonReadable()
	{
		$s = TStream::fromFile('php://output', 'wb');
		self::expectException(\RuntimeException::class);
		$s->getContents();
	}

	public function testNonSeekableStream()
	{
		// php://output is write-only and non-seekable.
		$s = TStream::fromFile('php://output', 'wb');
		self::assertFalse($s->isSeekable());
		try {
			$s->seek(0);
			self::fail('seek() must throw on a non-seekable stream.');
		} catch (\RuntimeException $e) {
			self::assertTrue(true);
		}
	}

	public function testNonSeekableReadablePipe()
	{
		// A popen pipe is readable but not seekable; read it through as one pass.
		$pipe = TTestIOHelper::pipeResource('streamed-bytes');
		$s = TStream::fromResource($pipe, false);   // borrowed: harness pcloses it
		self::assertTrue($s->isReadable());
		self::assertFalse($s->isSeekable());
		self::assertSame('streamed-bytes', $s->getContents());
		$s->close();
		TTestIOHelper::closeAny($pipe);
	}

	public function testPrependAndRemoveFilter()
	{
		$s = TStream::fromMemory();
		$f = $s->prependFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertNotFalse($f);
		self::assertCount(1, $s->getFilters());
		self::assertFalse($s->removeFilter('not-a-resource'));
		self::assertTrue($s->removeFilter($f));
		self::assertCount(0, $s->getFilters());
		$s->close();
	}

	public function testAppendFilterByClassStringAutoRegisters()
	{
		// A TStreamFilter subclass class-string is registered once and uses its default mode.
		$s = TStream::fromMemory();
		$handle = $s->appendFilter(TStreamTestUpcaseFilter::class);   // default mode is WRITE
		self::assertNotFalse($handle);
		self::assertTrue(TStreamTestUpcaseFilter::isRegistered());
		self::assertSame(['prado.test.stream.upcase'], $s->getFilterNames(), 'The registered name is tracked.');
		$s->write('abc');
		$s->seek(0);
		self::assertSame('ABC', $s->getContents());
		$s->close();
	}

	public function testPrependFilterByClassStringWithExplicitMode()
	{
		$s = TStream::fromMemory();
		$handle = $s->prependFilter(TStreamTestUpcaseFilter::class, STREAM_FILTER_WRITE);
		self::assertNotFalse($handle);
		$s->write('xy');
		$s->seek(0);
		self::assertSame('XY', $s->getContents());
		$s->close();
	}

	public function testAppendFilterByPlainNameStillWorks()
	{
		$s = TStream::fromMemory();
		$s->appendFilter('string.rot13', STREAM_FILTER_WRITE);   // plain name, explicit mode
		$s->write('hello');
		$s->seek(0);
		self::assertSame('uryyb', $s->getContents());
		$s->close();
	}

	public function testRemoveFilterByName()
	{
		$s = TStream::fromMemory();
		$s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$s->appendFilter('string.tolower', STREAM_FILTER_WRITE);
		self::assertCount(2, $s->getFilters());
		self::assertTrue($s->removeFilter('string.rot13'), 'Removes a filter by name.');
		self::assertSame(['string.tolower'], $s->getFilterNames());
		self::assertFalse($s->removeFilter('string.rot13'), 'Removing an absent name returns false.');
		$s->close();
	}

	public function testRemoveFilterWhoseFlushFailsKeepsItTracked()
	{
		$s = TStream::fromMemory();
		$handle = TTestFlushFailFilter::append($s, null, STREAM_FILTER_WRITE);
		self::assertFalse($s->removeFilter($handle), 'PHP keeps a filter whose final flush fails.');
		self::assertTrue($handle->isActive(), 'The handle stays active.');
		self::assertSame([$handle], $s->getFilters(), 'The stream still tracks the attached filter.');
		$s->close();
	}

	public function testRemoveFilterByNameRemovesFirstMatch()
	{
		$s = TStream::fromMemory();
		$s->appendFilter('string.rot13', STREAM_FILTER_WRITE);   // index 0 (front)
		$keep = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);   // index 1
		self::assertCount(2, $s->getFilters());
		self::assertTrue($s->removeFilter('string.rot13'));
		self::assertCount(1, $s->getFilters());
		self::assertSame($keep, $s->getFilters()[0], 'The second same-named filter remains.');
		$s->close();
	}

	public function testAppendFilterOnDetachedReturnsFalse()
	{
		$s = TStream::fromString('x');
		$s->detach();
		self::assertFalse($s->appendFilter('string.rot13'));
	}

	// ---- Issue #1693: a filter that cannot attach gives the documented false ----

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

	public function testAppendAndPrependUnknownFilterReturnFalse()
	{
		$s = TStream::fromString('abc');
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->appendFilter('no.such.filter')));
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->prependFilter('no.such.filter')));
		self::assertSame([], $s->getFilters(), 'No filter is tracked.');
		self::assertSame('abc', $s->getContents(), 'The stream reads unfiltered.');
		$s->close();
	}

	public function testAppendAndPrependFilterWithRefusedParametersReturnFalse()
	{
		if (!extension_loaded('zlib')) {
			self::markTestSkipped('The zlib extension, which provides zlib.inflate, is not loaded.');
		}
		$s = TStream::fromString('abc');
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->appendFilter('zlib.inflate', STREAM_FILTER_READ, ['window' => 99])));
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->prependFilter('zlib.inflate', STREAM_FILTER_READ, ['window' => 99])));
		self::assertSame([], $s->getFilters());
		// PHP attaches zlib.inflate with its default window and warns; the filter is removed.
		self::assertSame('abc', $s->getContents(), 'No filter is left on the stream.');
		$s->close();

		$resource = TTestIOHelper::memoryResource();
		self::assertFalse($this->withThrowingErrorHandler(fn () => TStreamFilter::attach($resource, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 99])));
		self::assertFalse($this->withThrowingErrorHandler(fn () => TStreamFilter::attach($resource, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 99], true)));
		TTestIOHelper::closeAny($resource);
	}

	public function testAttachReturnsTheFilterResource()
	{
		$resource = TTestIOHelper::memoryResource();
		$appended = TStreamFilter::attach($resource, 'string.rot13', STREAM_FILTER_WRITE);
		self::assertIsResource($appended);
		$prepended = TStreamFilter::attach($resource, 'string.toupper', STREAM_FILTER_WRITE, null, true);
		self::assertIsResource($prepended);
		fwrite($resource, 'abc');
		rewind($resource);
		self::assertSame('NOP', stream_get_contents($resource), 'The prepended filter runs first.');
		TTestIOHelper::closeAny($resource);
	}

	public function testAttachLeavesOtherWarningsToTheErrorHandler()
	{
		TStreamTestWarningFilter::registerOnce();
		$name = TStreamTestWarningFilter::getFilterName();
		$before = set_error_handler(null);
		restore_error_handler();

		$resource = TTestIOHelper::memoryResource();
		try {
			$this->withThrowingErrorHandler(fn () => TStreamFilter::attach($resource, $name, STREAM_FILTER_READ));
			self::fail('A warning the filter raises itself reaches the error handler.');
		} catch (TPhpErrorException $e) {
			self::assertStringContainsString('filter warning', $e->getMessage());
		}
		TTestIOHelper::closeAny($resource);

		// Without a previous handler the warning goes to PHP, masked here by `@`.
		$resource = TTestIOHelper::memoryResource();
		set_error_handler(null);
		try {
			$filter = @TStreamFilter::attach($resource, $name, STREAM_FILTER_READ);
		} finally {
			restore_error_handler();
		}
		self::assertIsResource($filter, 'A filter that warns and succeeds is attached.');
		TTestIOHelper::closeAny($resource);

		$after = set_error_handler(null);
		restore_error_handler();
		self::assertSame($before, $after, 'The error handler in place before the call is restored.');
	}

	public function testAppendAndPrependFilterWhoseOnCreateFailsReturnFalse()
	{
		$s = TStream::fromString('abc');
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->appendFilter(TStreamTestRefusingFilter::class)));
		self::assertFalse($this->withThrowingErrorHandler(fn () => $s->prependFilter(TStreamTestRefusingFilter::class)));
		self::assertSame([], $s->getFilters());
		self::assertSame('abc', $s->getContents());
		$s->close();
	}

	public function testStreamFilterAppendAndPrependToAResourceReturnFalseForAnUnknownFilter()
	{
		$resource = TTestIOHelper::memoryResource();
		self::assertFalse($this->withThrowingErrorHandler(fn () => TStreamFilter::append($resource, 'no.such.filter', STREAM_FILTER_READ)));
		self::assertFalse($this->withThrowingErrorHandler(fn () => TStreamFilter::prepend($resource, 'no.such.filter', STREAM_FILTER_READ)));
		self::assertFalse($this->withThrowingErrorHandler(fn () => TStreamTestRefusingFilter::append($resource)));
		TTestIOHelper::closeAny($resource);
	}

	// ---- Issue #1692: only a regular file, memory, or temp stream has a size ----

	public function testGetSizeOfAPipeIsNull()
	{
		$pipe = TTestIOHelper::pipeResource('0123456789ABCDEF');
		$s = TStream::fromResource($pipe, false);
		self::assertNull($s->getSize(), 'fstat() reports 0 for a pipe; the size is unknown.');
		self::assertSame('0123', $s->read(4));
		self::assertNull($s->getSize());
		self::assertSame('456789ABCDEF', $s->getContents());
		self::assertNull($s->getSize());
		$s->close();
		TTestIOHelper::closeAny($pipe);
	}

	public function testGetSizeOfASocketIsNull()
	{
		$pair = @stream_socket_pair(DIRECTORY_SEPARATOR === '\\' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
		if ($pair === false) {
			self::markTestSkipped('stream_socket_pair() is not available.');
		}
		fwrite($pair[1], 'hello');
		$s = TStream::fromResource($pair[0], false);
		self::assertNull($s->getSize());
		$s->close();
		fclose($pair[0]);
		fclose($pair[1]);
	}

	public function testGetSizeOfFileMemoryAndTempStreams()
	{
		$file = TStream::fromFile(TTestIOHelper::tempFile('0123456789'));
		self::assertSame(10, $file->getSize());
		$file->close();

		$memory = TStream::fromString('01234');
		self::assertSame(5, $memory->getSize());
		$memory->close();

		$temp = TStream::fromTemp(4);
		self::assertSame(0, $temp->getSize());
		$temp->write('0123456789');
		self::assertSame(10, $temp->getSize(), 'A temp stream spilled to a file keeps its size.');
		$temp->close();
	}

	public function testRemoveFilterOnDetachedReturnsFalse()
	{
		$s = TStream::fromString('x');
		$s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$s->detach();
		self::assertFalse($s->removeFilter('string.rot13'), 'Removing a filter on a detached stream is a no-op.');
	}

	public function testFilterExistsIsExactMatchNotWildcard()
	{
		// stream_get_filters() lists the wildcard name 'zlib.*', not the concrete 'zlib.deflate'.
		self::assertTrue(TStream::filterExists('string.rot13'), 'An exactly-registered name is found.');
		self::assertFalse(TStream::filterExists('zlib.deflate'), 'A concrete name under the zlib.* wildcard is not an exact match.');
		self::assertFalse(TStream::filterExists('definitely-not-a-filter'));
	}

	public function testFilterLookupByNameAndHandle()
	{
		$s = TStream::fromMemory();
		self::assertFalse($s->hasFilter('string.rot13'));
		self::assertNull($s->getFilterIndex('string.rot13'));

		$a = $s->appendFilter('string.tolower', STREAM_FILTER_WRITE);
		$b = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);

		// by name
		self::assertTrue($s->hasFilter('string.rot13'));
		self::assertTrue($s->hasFilter('string.tolower'));
		self::assertFalse($s->hasFilter('zlib.inflate'));
		self::assertSame(0, $s->getFilterIndex('string.tolower'));
		self::assertSame(1, $s->getFilterIndex('string.rot13'));
		self::assertNull($s->getFilterIndex('zlib.inflate'));

		// by handle
		self::assertTrue($s->hasFilter($a));
		self::assertSame(0, $s->getFilterIndex($a));
		self::assertSame(1, $s->getFilterIndex($b));

		self::assertSame(['string.tolower', 'string.rot13'], $s->getFilterNames());
		$s->close();
	}

	public function testFilterIndexReflectsPrependOrderAndRemoval()
	{
		$s = TStream::fromMemory();
		$appended = $s->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$s->prependFilter('string.tolower', STREAM_FILTER_WRITE);

		// prepend goes to the front (index 0)
		self::assertSame(0, $s->getFilterIndex('string.tolower'));
		self::assertSame(1, $s->getFilterIndex('string.rot13'));

		$s->removeFilter($appended);
		self::assertFalse($s->hasFilter('string.rot13'));
		self::assertSame(0, $s->getFilterIndex('string.tolower'));
		self::assertSame(['string.tolower'], $s->getFilterNames());
		$s->close();
	}

	public function testOnSeekEventFires()
	{
		$s = TStream::fromString('abcdef');
		$log = (new TTestIOEventLog())->listenTo($s, ['onSeek']);
		$s->seek(2);
		$s->rewind();
		self::assertSame([2, 0], $log->paramsOf('onSeek'));
		$s->close();
	}

	public function testDyWriteBehaviorIntercepts()
	{
		$s = TStream::fromMemory();
		$s->attachBehavior('doubler', new TDoubleWriteBehavior());
		self::assertSame(10, $s->write('abcde'), 'dyWrite doubled the reported count.');
		$s->close();
	}

	public function testForThrowsOnUnusableValue()
	{
		self::expectException(\Prado\Exceptions\TIOException::class);
		TStream::for([1, 2, 3]);
	}

	public function testReattachRecomputesCapabilitiesAndClosesPrior()
	{
		$ro = TTestIOHelper::tempResource('rb');      // read-only
		$rw = TTestIOHelper::tempResource('r+b');     // read-write
		$s = TStream::fromResource($ro, true);
		self::assertFalse($s->isWritable());
		$s->attachResource($rw, true);
		self::assertFalse(is_resource($ro), 'prior owned handle closed on re-attach');
		self::assertTrue($s->isWritable(), 'capabilities recomputed after re-attach');
		$s->close();
	}

	public function testCapabilityOverrideSeamGovernsSeek()
	{
		// A subclass override of isSeekable() must govern seek() even though the
		// underlying handle is really seekable (the self-encapsulation seam).
		$s = new TTestStream(TTestIOHelper::memoryResource());
		$s->write('payload');
		$s->forceSeekable = false;
		self::assertFalse($s->isSeekable());
		$this->expectException(\RuntimeException::class);
		try {
			$s->seek(0);
		} finally {
			$s->close();
		}
	}

	public function testCapabilityOverrideSeamGovernsReadAndWrite()
	{
		$s = new TTestStream(TTestIOHelper::memoryResource());
		$s->forceReadable = false;
		$s->forceWritable = false;
		$readThrew = false;
		try {
			$s->read(1);
		} catch (\RuntimeException $e) {
			$readThrew = true;
		}
		self::assertTrue($readThrew, 'read() honors the overridden readable capability.');
		$this->expectException(\RuntimeException::class);
		try {
			$s->write('x');
		} finally {
			$s->close();
		}
	}

	public function testCapabilityDyHooksVetoReadAndWrite()
	{
		// A behavior's dyIsReadable/dyIsWritable hooks force the capability false, so the
		// PSR is*() methods report false and read()/write() throw.
		$s = TStream::fromMemory();
		$s->attachBehavior('noio', new TNoReadWriteBehavior());
		self::assertFalse($s->isReadable());
		self::assertFalse($s->isWritable());
		self::assertTrue($s->isSeekable(), 'Other capabilities are unaffected.');

		$threw = false;
		try {
			$s->write('x');
		} catch (\RuntimeException $e) {
			$threw = true;
		}
		self::assertTrue($threw, 'write() throws when the writable capability is vetoed.');

		$s->detachBehavior('noio');
		self::assertTrue($s->isReadable());
		self::assertTrue($s->isWritable());
		$s->close();
	}

	public function testDyHooksIgnoredByADynamicBehaviorKeepTheirValue()
	{
		// An IDynamicMethods behavior whose __dycall returns null for the dyRead, dyWrite, and dyIs* hooks
		// leaves the data, the byte count, and the capabilities as they are.
		$s = TStream::fromMemory();
		$behavior = new TTestNullDynamicBehavior();
		$s->attachBehavior('nulldy', $behavior);
		self::assertSame(5, $s->write('abcde'));
		self::assertContains('dyWrite', $behavior->events);
		$s->rewind();
		self::assertSame('abcde', $s->read(5));
		self::assertContains('dyRead', $behavior->events);
		self::assertTrue($s->isReadable());
		self::assertTrue($s->isWritable());
		self::assertTrue($s->isSeekable());
		$s->close();
	}

	/**
	 * Factories for one writable stream of each seekable kind holding 'abc'.
	 */
	public static function seekPastEndStreamProvider(): array
	{
		return [
			'memory' => [static fn () => TStream::fromMemory()],
			'temp' => [static fn () => TStream::fromTemp()],
			'TMemoryStream' => [static fn () => new TMemoryStream()],
			'TTempStream' => [static fn () => new TTempStream()],
			'file' => [static fn () => TStream::fromFile(TTestIOHelper::tempFile(), 'r+b')],
		];
	}

	/**
	 * @dataProvider seekPastEndStreamProvider
	 */
	public function testSeekPastEndLeavesTheSizeUntilAWrite(\Closure $factory)
	{
		$s = $factory();
		$s->write('abc');
		$s->seek(6);
		self::assertSame(6, $s->tell());
		self::assertSame(3, $s->getSize());
		self::assertFalse($s->eof());
		self::assertSame('', $s->read(4));
		self::assertTrue($s->eof());
		self::assertSame('', $s->getContents());
		self::assertSame(6, $s->tell(), 'A read past the end does not move the position.');
		self::assertSame(1, $s->write('Z'));
		self::assertSame(7, $s->tell());
		self::assertSame(7, $s->getSize());
		self::assertSame("abc\0\0\0Z", (string) $s);
		$s->close();
	}

	/**
	 * @dataProvider seekPastEndStreamProvider
	 */
	public function testSeekPastEndRelativeToTheEndAndCurrentPosition(\Closure $factory)
	{
		$s = $factory();
		$s->write('abc');
		$s->seek(2, SEEK_END);
		self::assertSame(5, $s->tell());
		$s->seek(1, SEEK_CUR);
		self::assertSame(6, $s->tell());
		$s->seek(-4, SEEK_CUR);
		self::assertSame(2, $s->tell(), 'A relative seek resolves against the past-end position.');
		self::assertSame('c', $s->read(1));
		$s->seek(5);
		$s->seek(0, SEEK_END);
		self::assertSame(3, $s->tell(), 'A seek within the stream clears the past-end position.');
		$s->write('d');
		self::assertSame('abcd', (string) $s);
		$s->close();
	}

	/**
	 * @dataProvider seekPastEndStreamProvider
	 */
	public function testSeekBeforeTheStartStillThrows(\Closure $factory)
	{
		$s = $factory();
		$s->write('abc');
		try {
			$s->seek(-1);
			self::fail('A negative position must throw.');
		} catch (\RuntimeException $e) {
			self::assertSame(3, $s->tell());
		} finally {
			$s->close();
		}
	}

	public function testSeekPastEndRecordsAMemoryOrTempPosition()
	{
		// seekPastEnd() runs after a failed fseek, which only PHP 8.2 produces; invoke it on any version.
		$s = TStream::fromMemory();
		$s->write('abc');
		$resource = $s->getResource();
		self::assertFalse(PradoUnit::invoke($s, 'seekPastEnd', $resource, 3, SEEK_SET, 3), 'The end itself is within the stream.');
		self::assertFalse(PradoUnit::invoke($s, 'seekPastEnd', $resource, 1, SEEK_CUR, 3), 'A SEEK_CUR arrives resolved.');
		self::assertTrue(PradoUnit::invoke($s, 'seekPastEnd', $resource, 2, SEEK_END, 3));
		self::assertSame(5, $s->tell());
		self::assertTrue(PradoUnit::invoke($s, 'seekPastEnd', $resource, 6, SEEK_SET, 5));
		self::assertSame(6, $s->tell());
		self::assertSame(3, ftell($resource), 'The resource pointer waits at the end.');
		self::assertSame(3, $s->getSize());
		$s->write('Z');
		self::assertSame("abc\0\0\0Z", (string) $s);
		$s->close();
	}

	public function testSeekPastEndReturnsAFailedSeekToItsPosition()
	{
		$s = TStream::fromMemory();
		$s->write('abc');
		$resource = $s->getResource();
		self::assertFalse(PradoUnit::invoke($s, 'seekPastEnd', $resource, -1, SEEK_SET, 1));
		self::assertSame(1, $s->tell());
		PradoUnit::invoke($s, 'seekPastEnd', $resource, 6, SEEK_SET, 1);
		self::assertFalse(PradoUnit::invoke($s, 'seekPastEnd', $resource, -9, SEEK_END, 6));
		self::assertSame(6, $s->tell(), 'A failed seek keeps the past-end position.');
		self::assertSame(3, ftell($resource));
		$s->close();
	}

	public function testSeekPastEndIgnoresAFileStream()
	{
		$s = TStream::fromFile(TTestIOHelper::tempFile('abc'), 'r+b');
		self::assertFalse(PradoUnit::invoke($s, 'seekPastEnd', $s->getResource(), 6, SEEK_SET, 0));
		self::assertSame(0, $s->tell());
		$s->close();
	}

	public function testFillPastEndGapKeepsAStreamThatGrewPastThePosition()
	{
		$s = TStream::fromMemory();
		$s->write('abc');
		$resource = $s->getResource();
		PradoUnit::invoke($s, 'seekPastEnd', $resource, 5, SEEK_SET, 3);
		fwrite($resource, 'defghij'); // grows the stream past the recorded position behind the TStream
		$s->write('Z');
		self::assertSame('abcdeZghij', (string) $s);
		$s->close();
	}

	public function testPastEndPositionResetsOnDetach()
	{
		$s = TStream::fromMemory();
		$s->write('abc');
		PradoUnit::invoke($s, 'seekPastEnd', $s->getResource(), 6, SEEK_SET, 3);
		$resource = $s->detach();
		$s->attachResource($resource);
		self::assertSame(3, $s->tell());
		$s->close();
	}
}

/**
 * Behavior that upper-cases bytes as they are read, via the dyRead hook.
 */
class TUpperReadBehavior extends \Prado\Util\TBehavior
{
	public function dyRead($data, $length, $chain = null)
	{
		$data = strtoupper($data);
		if ($chain !== null) {
			return $chain->dyRead($data, $length);
		}
		return $data;
	}
}

/**
 * Behavior that doubles the reported write byte-count, via the dyWrite hook.
 */
class TDoubleWriteBehavior extends \Prado\Util\TBehavior
{
	public function dyWrite($written, $string, $chain = null)
	{
		$written *= 2;
		if ($chain !== null) {
			return $chain->dyWrite($written, $string);
		}
		return $written;
	}
}

/**
 * Behavior that vetoes the readable and writable capabilities, via the dyIs* hooks.
 */
class TNoReadWriteBehavior extends \Prado\Util\TBehavior
{
	public function dyIsReadable($readable, $chain = null)
	{
		if ($chain !== null) {
			$chain->dyIsReadable($readable);
		}
		return false;
	}

	public function dyIsWritable($writable, $chain = null)
	{
		if ($chain !== null) {
			$chain->dyIsWritable($writable);
		}
		return false;
	}
}

/**
 * Upper-casing filter for exercising {@see TStream::appendFilter()} with a class-string.
 */
class TStreamTestUpcaseFilter extends \Prado\IO\Filter\TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.stream.upcase';
	}

	public static function getDefaultMode(): int
	{
		return STREAM_FILTER_WRITE;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = strtoupper($bucket->data);
		return PSFS_PASS_ON;
	}
}

/**
 * A filter whose {@see onCreate()} fails, so PHP cannot attach it.
 */
class TStreamTestRefusingFilter extends \Prado\IO\Filter\TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.stream.refusing';
	}

	public function onCreate(): bool
	{
		return false;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_PASS_ON;
	}
}

/**
 * A filter whose {@see onCreate()} raises a warning of its own and succeeds.
 */
class TStreamTestWarningFilter extends \Prado\IO\Filter\TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.stream.warning';
	}

	public function onCreate(): bool
	{
		trigger_error('filter warning', E_USER_WARNING);
		return true;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_PASS_ON;
	}
}
