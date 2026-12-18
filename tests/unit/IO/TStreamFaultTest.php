<?php

namespace Prado\Test\Unit\IO;

use Prado\Exceptions\TIOException;
use Prado\IO\TStream;
use Prado\Prado;
use Prado\Test\Unit\Harness\IO\TTestFaultyStreamWrapper;
use Prado\Test\Unit\Harness\IO\TTestIOEventLog;
use Prado\Test\Unit\Harness\IO\TTestIOHelper;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for the failure and edge paths of {@see \Prado\IO\TStream}: a detached
 * or externally closed resource, a failed stat, write, tell, truncate, or seek, the
 * filter registry lookups, and the coercion of unusual values.
 *
 * {@see TTestFaultyStreamWrapper} supplies the resource whose operations fail.
 */
class TStreamFaultTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TTestFaultyStreamWrapper::reset();
		TTestIOHelper::removeTempFiles();
	}

	public function testToStringReadsFromCurrentPositionWhenSeekThrows()
	{
		$stream = new class (TTestIOHelper::tempResource()) extends TStream {
			public function seek(int $offset, int $whence = SEEK_SET): void
			{
				throw new \RuntimeException('seek forbidden');
			}
		};
		$stream->write('abcdef');
		fseek($stream->getResource(), 2);
		self::assertSame('cdef', (string) $stream);
		$stream->close();
	}

	public function testToStringOfNonSeekableStreamReadsFromCurrentPosition()
	{
		$pipe = TTestIOHelper::pipeResource('piped');
		$stream = TStream::fromResource($pipe);
		self::assertFalse($stream->isSeekable());
		self::assertSame('piped', (string) $stream);
		TTestIOHelper::closeAny($pipe);
	}

	public function testGetSizeIsCachedUntilAWrite()
	{
		$stream = TStream::fromString('abc');
		self::assertSame(3, $stream->getSize());
		fwrite($stream->getResource(), 'defg');
		self::assertSame(3, $stream->getSize(), 'The cached size is returned.');
		$stream->write('h');
		self::assertSame(5, $stream->getSize());
		$stream->close();
	}

	public function testGetSizeIsNullWithoutAStat()
	{
		$stream = TStream::fromResource(TTestFaultyStreamWrapper::open(['stat' => false]), true);
		self::assertNull($stream->getSize());
		$stream->close();
		self::assertNull($stream->getSize(), 'A closed stream has no size.');
	}

	public function testGetSizeIsNullForAPipe()
	{
		$pipe = TTestIOHelper::pipeResource('piped');
		$stream = TStream::fromResource($pipe);
		self::assertNull($stream->getSize());
		TTestIOHelper::closeAny($pipe);
	}

	public function testTellThrowsWhenThePositionIsUnknown()
	{
		$stream = TStream::fromResource(TTestFaultyStreamWrapper::open(['tell' => -1]), true);
		$stream->seek(3);
		try {
			$stream->tell();
			self::fail('tell() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Unable to determine stream position', $e->getMessage());
		}
		$stream->close();
	}

	public function testEofOfADetachedStreamIsTrue()
	{
		$stream = TStream::fromString('abc');
		self::assertFalse($stream->eof());
		$stream->close();
		self::assertTrue($stream->eof());
	}

	public function testSeekPastEndWithoutAStatIsRefused()
	{
		$stream = TStream::fromMemory();
		$faulty = TTestFaultyStreamWrapper::open(['stat' => false]);
		self::assertFalse(PradoUnit::invoke($stream, 'seekPastEnd', $faulty, 10, SEEK_SET, 0));
		fclose($faulty);
		$stream->close();
	}

	public function testFillPastEndGapExtendsAStreamWithoutAStat()
	{
		$stream = TStream::fromMemory();
		$faulty = TTestFaultyStreamWrapper::open(['stat' => false]);
		PradoUnit::invoke($stream, 'setPastEndPositionDirect', 4);
		PradoUnit::invoke($stream, 'fillPastEndGap', $faulty);
		self::assertSame(4, ftell($faulty));
		self::assertNull(PradoUnit::invoke($stream, 'getPastEndPositionDirect'));
		fclose($faulty);
		$stream->close();
	}

	public static function fillFailureProvider(): array
	{
		return [
			'truncate fails' => [['stat' => false, 'truncate' => false]],
			'seek fails' => [['seek' => false]],
		];
	}

	/**
	 * @dataProvider fillFailureProvider
	 */
	public function testFillPastEndGapFailureRaisesOnErrorAndThrows(array $faults)
	{
		$stream = TStream::fromMemory();
		$log = (new TTestIOEventLog())->listenTo($stream, ['onError']);
		$faulty = TTestFaultyStreamWrapper::open($faults);
		PradoUnit::invoke($stream, 'setPastEndPositionDirect', 4);
		try {
			PradoUnit::invoke($stream, 'fillPastEndGap', $faulty);
			self::fail('fillPastEndGap() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Unable to extend the stream to position 4', $e->getMessage());
		}
		self::assertSame(['onError'], $log->events());
		self::assertSame(['write'], $log->paramsOf('onError'));
		fclose($faulty);
		$stream->close();
	}

	public function testWriteFailureRaisesOnErrorAndThrows()
	{
		$stream = TStream::fromResource(TTestFaultyStreamWrapper::open(['write' => -1]), true);
		$log = (new TTestIOEventLog())->listenTo($stream, ['onError']);
		try {
			$stream->write('abc');
			self::fail('write() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Unable to write to stream', $e->getMessage());
		}
		self::assertSame(['write'], $log->paramsOf('onError'));
		$stream->close();
	}

	public function testReadFailureRaisesOnErrorAndThrows()
	{
		$stream = TStream::fromResource(TTestFaultyStreamWrapper::open(['read' => false]), true);
		$log = (new TTestIOEventLog())->listenTo($stream, ['onError']);
		try {
			$stream->read(3);
			self::fail('read() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Unable to read from stream', $e->getMessage());
		}
		self::assertSame(['read'], $log->paramsOf('onError'));
		$stream->close();
	}

	public function testWriteAndGetContentsOfAnExternallyClosedResourceThrow()
	{
		$resource = TTestIOHelper::tempResource();
		$stream = TStream::fromResource($resource);
		fclose($resource);
		self::assertTrue($stream->isWritable(), 'The capability is cached from the mode.');
		try {
			$stream->write('abc');
			self::fail('write() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Cannot write to a detached stream', $e->getMessage());
		}
		try {
			$stream->getContents();
			self::fail('getContents() did not throw.');
		} catch (\RuntimeException $e) {
			self::assertSame('Cannot read from a detached stream', $e->getMessage());
		}
	}

	public function testGetContentsAfterAFailedReadIsEmpty()
	{
		$stream = TStream::fromResource(TTestFaultyStreamWrapper::open(['read' => false]), true);
		self::assertSame('', $stream->getContents());
		$stream->close();
	}

	public function testPrependFilterOnADetachedStreamFails()
	{
		$stream = TStream::fromMemory();
		$stream->close();
		self::assertFalse($stream->prependFilter('string.toupper'));
		self::assertFalse($stream->appendFilter('string.toupper'));
	}

	public function testRemoveFilterAlreadyRemovedUntracksIt()
	{
		$stream = TStream::fromMemory();
		$handle = $stream->appendFilter('string.toupper', STREAM_FILTER_WRITE);
		stream_filter_remove($handle->getResource());
		self::assertFalse($stream->removeFilter($handle));
		self::assertFalse($stream->hasFilter($handle));
		self::assertFalse($stream->removeFilter($handle), 'An untracked filter is not removed.');
		$stream->close();
	}

	public function testFilterLookupByResourceAndUnusableValue()
	{
		$stream = TStream::fromMemory();
		$first = $stream->appendFilter('string.toupper', STREAM_FILTER_WRITE);
		$second = $stream->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		self::assertSame(1, $stream->getFilterIndex($second->getResource()));
		self::assertSame($first, $stream->getFilterHandle($first->getResource()));
		self::assertNull($stream->getFilterIndex(42), 'A value that is no handle, name, or resource matches nothing.');
		self::assertNull($stream->getFilterIndex(TTestIOHelper::tempResource()), 'An unrelated resource matches nothing.');
		$stream->close();
	}

	public function testForgetFilterByNameAndUnknownName()
	{
		$stream = TStream::fromMemory();
		$first = $stream->appendFilter('string.toupper', STREAM_FILTER_WRITE);
		$second = $stream->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$stream->forgetFilter('no.such.filter');
		self::assertSame([$first, $second], $stream->getFilters());
		$stream->forgetFilter('string.rot13');
		self::assertSame([$first], $stream->getFilters());
		self::assertTrue(is_resource($second->getResource()), 'forgetFilter() does not detach.');
		$stream->forgetFilter('string.toupper');
		self::assertSame([], $stream->getFilters(), 'The first filter is found by name.');
		stream_filter_remove($second->getResource());
		stream_filter_remove($first->getResource());
		$stream->close();
	}

	public static function forScalarProvider(): array
	{
		return [
			'int' => [42, '42'],
			'float' => [1.5, '1.5'],
			'stringable' => [new class () {
				public function __toString(): string
				{
					return 'text';
				}
			}, 'text'],
		];
	}

	/**
	 * @dataProvider forScalarProvider
	 */
	public function testForCoercesScalarsAndStringables(mixed $value, string $expected)
	{
		$stream = TStream::for($value);
		self::assertSame($expected, (string) $stream);
		$stream->close();
	}

	public static function forUnusableProvider(): array
	{
		return [
			'bool' => [true],
			'plain object' => [new \stdClass()],
		];
	}

	/**
	 * @dataProvider forUnusableProvider
	 */
	public function testForThrowsOnBoolAndPlainObject(mixed $value)
	{
		self::expectException(TIOException::class);
		TStream::for($value);
	}

	public function testFromFileWithAContext()
	{
		$path = TTestIOHelper::tempFile('context');
		$stream = TStream::fromFile($path, 'rb', false, stream_context_create());
		self::assertSame('context', $stream->getContents());
		$stream->close();

		self::expectException(TIOException::class);
		TStream::fromFile($path . '.missing', 'rb', false, stream_context_create());
	}

	public function testFromFileRestoresTheErrorHandlerWhenFopenThrows()
	{
		foreach ([null, stream_context_create()] as $context) {
			$before = set_error_handler(null);
			set_error_handler($before);
			try {
				TStream::fromFile("bad\0name", 'rb', false, $context);
				self::fail('fromFile() did not throw.');
			} catch (\ValueError $e) {
				$after = set_error_handler(null);
				set_error_handler($after);
				self::assertSame($before, $after, 'The error handler is restored.');
			}
		}
	}

	public function testForgetFilterOfAForeignHandle()
	{
		$other = TStream::fromMemory();
		$foreign = $other->appendFilter('string.toupper', STREAM_FILTER_WRITE);
		$stream = TStream::fromMemory();
		$stream->forgetFilter($foreign);
		self::assertSame([], $stream->getFilters());
		self::assertFalse($stream->hasFilter($foreign));
		self::assertNull($stream->getFilterIndex('string.toupper'));

		$first = $stream->appendFilter('string.toupper', STREAM_FILTER_WRITE);
		$second = $stream->appendFilter('string.rot13', STREAM_FILTER_WRITE);
		$stream->forgetFilter($foreign);
		self::assertSame([$first, $second], $stream->getFilters());
		self::assertFalse($stream->hasFilter($foreign));
		self::assertNull($stream->getFilterIndex('no.such.filter'));
		self::assertSame(0, $stream->getFilterIndex($first->getResource()));
		$stream->forgetFilter($second);
		self::assertSame([$first], $stream->getFilters());
		stream_filter_remove($second->getResource());
		$stream->close();
		$other->close();
	}

	// ---- Issue #1747: a failed fseek() or fread() throws the documented \RuntimeException ----

	/**
	 * Runs a callback under {@see Prado::phpErrorHandler()}, which throws for a warning or notice.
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

	public function testSeekEndOnAZlibStreamThrowsRuntimeException()
	{
		$file = TTestIOHelper::tempFile(gzencode('hello world'));
		$stream = TStream::fromResource(fopen('compress.zlib://' . $file, 'rb'), true);
		try {
			$this->withThrowingErrorHandler(fn () => $stream->seek(0, SEEK_END));
			self::fail('A \RuntimeException is thrown.');
		} catch (\RuntimeException $e) {
			self::assertStringContainsString('Unable to seek', $e->getMessage());
		} finally {
			$stream->close();
		}
	}

	public function testSeekOnAWrapperWithoutStreamSeekThrowsRuntimeException()
	{
		stream_wrapper_register(TStreamFaultTestNoSeekWrapper::PROTOCOL, TStreamFaultTestNoSeekWrapper::class);
		try {
			$stream = TStream::fromResource(fopen(TStreamFaultTestNoSeekWrapper::PROTOCOL . '://x', 'rb'), true);
			self::assertTrue($stream->isSeekable(), 'PHP reports a wrapper stream as seekable.');
			try {
				$this->withThrowingErrorHandler(fn () => $stream->seek(2));
				self::fail('A \RuntimeException is thrown.');
			} catch (\RuntimeException $e) {
				self::assertStringContainsString('Unable to seek', $e->getMessage());
			}
			$stream->close();
		} finally {
			stream_wrapper_unregister(TStreamFaultTestNoSeekWrapper::PROTOCOL);
		}
	}

	public function testReadOfADirectoryHandleThrowsRuntimeException()
	{
		if (PHP_OS_FAMILY === 'Windows') {
			self::markTestSkipped('Windows cannot open a directory as a file.');
		}
		$stream = TStream::fromResource(fopen(__DIR__, 'rb'), true);
		try {
			$this->withThrowingErrorHandler(fn () => $stream->read(10));
			self::fail('A \RuntimeException is thrown.');
		} catch (\RuntimeException $e) {
			self::assertSame('Unable to read from stream', $e->getMessage());
		} finally {
			$stream->close();
		}
	}
}

/**
 * A read-only stream wrapper without stream_seek, so PHP's fseek() warns
 * "Stream does not support seeking".
 */
class TStreamFaultTestNoSeekWrapper
{
	public const PROTOCOL = 'prado-test-noseek';

	/** @var mixed The stream context PHP assigns. */
	public $context;

	private string $_data = 'abcdef';

	public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
	{
		return true;
	}

	public function stream_read(int $count): string
	{
		$chunk = substr($this->_data, 0, $count);
		$this->_data = substr($this->_data, strlen($chunk));
		return $chunk;
	}

	public function stream_eof(): bool
	{
		return $this->_data === '';
	}
}
