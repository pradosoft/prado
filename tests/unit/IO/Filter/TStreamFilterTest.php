<?php

namespace Prado\Test\Unit\IO\Filter;

use Prado\Exceptions\TIOException;
use Prado\Exceptions\TPhpErrorException;
use Prado\IO\TStream;
use Prado\IO\Filter\TStreamFilter;
use Prado\Test\Unit\Harness\IO\TTestFlushFailFilter;

class TStreamFilterTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		TRot13TestFilter::registerOnce();
	}

	public function testRegisterOnceIsIdempotentAndRegistered()
	{
		TRot13TestFilter::registerOnce();   // second call is a no-op
		self::assertTrue(TRot13TestFilter::isRegistered());
		self::assertContains('prado.test.rot13', TStreamFilter::getRegisteredFilters());
	}

	public function testRegisterOnceRefusesANameHeldByAnotherClass()
	{
		TUpperSharedTestFilter::registerOnce();
		try {
			TReverseSharedTestFilter::registerOnce();
			self::fail('A name held by another class is refused.');
		} catch (TIOException $e) {
			self::assertStringContainsString(TUpperSharedTestFilter::class, $e->getMessage(), 'The message names the class that holds the name.');
		}
		self::assertSame(TUpperSharedTestFilter::class, TReverseSharedTestFilter::getRegisteredClass(), 'The name stays with the first class.');
		self::assertTrue(TReverseSharedTestFilter::isRegistered(), 'isRegistered() answers for the name.');
	}

	public function testRegisterOnceRefusesANameRegisteredOutsideRegister()
	{
		$name = 'prado.test.direct.' . bin2hex(random_bytes(4));
		self::assertTrue(stream_filter_register($name, TRot13TestFilter::class));
		self::assertNull(TStreamFilter::getRegisteredClass($name), 'A direct registration is not recorded.');
		$this->expectException(TIOException::class);
		TRot13TestFilter::registerOnce($name);
	}

	public function testRegisterOnceRefusesASubclassUnderItsParentsName()
	{
		TRot13TestFilter::registerOnce();
		try {
			TRot13ChildTestFilter::registerOnce();
			self::fail('A subclass under its parent\'s name is refused.');
		} catch (TIOException $e) {
			self::assertStringContainsString(TRot13ChildTestFilter::class, $e->getMessage(), 'The message names the refused class.');
		}
		TRot13ChildTestFilter::registerOnce('prado.test.rot13.child');
		self::assertSame(TRot13ChildTestFilter::class, TStreamFilter::getRegisteredClass('prado.test.rot13.child'), 'A subclass registers under a name of its own.');
	}

	public function testRegisterOnceAcceptsASubclassOverride()
	{
		TOverrideChildTestFilter::registerOnce();
		TOverrideParentTestFilter::registerOnce();   // the subclass holds the name: an override
		self::assertSame(TOverrideChildTestFilter::class, TOverrideParentTestFilter::getRegisteredClass());

		$s = new TStream(fopen('php://memory', 'w+'));
		$s->appendFilter(TOverrideParentTestFilter::class, STREAM_FILTER_WRITE);
		$s->write('abc');
		$s->rewind();
		self::assertSame('cba', stream_get_contents($s->getResource()), 'The overriding subclass filters the stream.');
		$s->close();
	}

	public function testRegisterDuplicateThrows()
	{
		$this->expectException(TIOException::class);
		TRot13TestFilter::register();   // already registered by setUp
	}

	public function testFilterTransformsAndRemoves()
	{
		$s = TStream::fromMemory();
		$handle = TRot13TestFilter::append($s->getResource(), null, STREAM_FILTER_WRITE);
		self::assertNotFalse($handle);
		$s->write('hello');
		$s->seek(0);
		self::assertSame('uryyb', $s->getContents());   // rot13('hello')
		self::assertTrue(TRot13TestFilter::remove($handle));
		self::assertFalse(TRot13TestFilter::remove('not-a-resource'));
		$s->close();
	}

	public function testReadModeFilterTransformsOnRead()
	{
		$s = TStream::fromMemory();
		$s->write('hello');                 // raw, unfiltered
		$s->seek(0);
		$handle = TRot13TestFilter::append($s->getResource(), null, STREAM_FILTER_READ);
		self::assertNotFalse($handle);
		self::assertSame('uryyb', $s->getContents(), 'A read-mode filter transforms bytes as they are read.');
		$s->close();
	}

	public function testIsRegisteredAndBaseDefaultMode()
	{
		self::assertTrue(TStreamFilter::isRegistered('prado.test.rot13'));
		self::assertFalse(TStreamFilter::isRegistered('prado.test.never-registered'));
		self::assertSame(STREAM_FILTER_ALL, TStreamFilter::getDefaultMode(), 'The base default mode is STREAM_FILTER_ALL.');
	}

	public function testEmptyNameRegisterThrows()
	{
		$this->expectException(TIOException::class);
		TStreamFilter::register('');   // base has no name
	}

	public function testPrependTransformsAndRemoves()
	{
		$s = TStream::fromMemory();
		$handle = TRot13TestFilter::prepend($s->getResource(), null, STREAM_FILTER_WRITE);
		self::assertNotFalse($handle);
		$s->write('hello');
		$s->seek(0);
		self::assertSame('uryyb', $s->getContents());
		self::assertTrue(TRot13TestFilter::remove($handle));
		$s->close();
	}

	public function testDefaultModeUsedWhenModeIsNull()
	{
		// TLifecycleTestFilter defaults to STREAM_FILTER_WRITE, so a null mode filters writes.
		TLifecycleTestFilter::registerOnce();
		$s = TStream::fromMemory();
		TLifecycleTestFilter::append($s->getResource());   // null mode -> getDefaultMode()
		$s->write('hi');
		$s->seek(0);
		self::assertSame('HI', $s->getContents());
		$s->close();
	}

	public function testParamsReachOnCreateAndOnCloseRuns()
	{
		TLifecycleTestFilter::registerOnce();
		$created = TLifecycleTestFilter::$created;
		$closed = TLifecycleTestFilter::$closed;
		$s = TStream::fromMemory();
		$handle = TLifecycleTestFilter::append($s->getResource(), null, STREAM_FILTER_WRITE, ['k' => 'v']);
		self::assertSame($created + 1, TLifecycleTestFilter::$created, 'onCreate ran on attach.');
		self::assertSame(['k' => 'v'], TLifecycleTestFilter::$seenParams, 'params reached onCreate.');
		TLifecycleTestFilter::remove($handle);
		self::assertSame($closed + 1, TLifecycleTestFilter::$closed, 'onClose ran on remove.');
		$s->close();
	}

	public function testRemoveOfARawFilterWhoseFlushFailsReturnsFalse()
	{
		TTestFlushFailFilter::registerOnce();
		$s = TStream::fromMemory();
		$filter = TStreamFilter::attach($s->getResource(), TTestFlushFailFilter::getFilterName(), STREAM_FILTER_WRITE);
		self::assertFalse(TStreamFilter::remove($filter), 'PHP keeps a filter whose final flush fails.');
		self::assertIsResource($filter, 'The filter is still attached.');
		$s->close();
	}

	public function testFatalFilterFailsTheWrite()
	{
		TFatalTestFilter::registerOnce();
		$s = TStream::fromMemory();
		$resource = $s->getResource();
		TFatalTestFilter::append($resource, null, STREAM_FILTER_WRITE);
		self::assertFalse(@fwrite($resource, 'data'), 'A PSFS_ERR_FATAL filter fails the write.');
		$s->close();
	}

	public function testBaseHasNoFilterName()
	{
		self::assertSame('', TStreamFilter::getFilterName());
		self::assertFalse(TStreamFilter::isRegistered(''));
	}

	public function testRegisterOnceOfAnEmptyNameDoesNothing()
	{
		$before = TStreamFilter::getRegisteredFilters();
		TStreamFilter::registerOnce('');
		self::assertSame($before, TStreamFilter::getRegisteredFilters());
	}

	public function testAppendAndPrependOfAnUnregisteredFilterReturnFalse()
	{
		$s = TStream::fromMemory();
		try {
			self::assertFalse(TRot13TestFilter::append($s->getResource(), 'prado.test.unregistered'));
			self::assertFalse(TRot13TestFilter::prepend($s->getResource(), 'prado.test.unregistered'));
		} finally {
			$s->close();
		}
	}

	public function testAttachOfABuiltInFilterThatRefusesItsParameterLeavesTheReadStreamUnchanged()
	{
		if (!extension_loaded('zlib')) {
			self::markTestSkipped('The zlib.deflate filter requires zlib.');
		}
		foreach ([false, true] as $prepend) {
			$s = TStream::fromString('plain');
			try {
				self::assertFalse(TStreamFilter::attach($s->getResource(), 'zlib.deflate', STREAM_FILTER_READ, ['level' => 42], $prepend));
				self::assertSame('plain', stream_get_contents($s->getResource()), 'The refused filter puts no bytes in the read buffer.');
			} finally {
				$s->close();
			}
		}
	}

	public function testAttachOfABuiltInFilterThatRefusesItsParameterLeavesTheWrittenStreamUnchanged()
	{
		$refused = [];
		if (extension_loaded('zlib')) {
			$refused[] = ['zlib.deflate', ['level' => 42]];
			$refused[] = ['zlib.inflate', ['window' => 99]];
		}
		if (extension_loaded('bz2')) {
			$refused[] = ['bzip2.compress', ['blocks' => 99]];
		}
		if ($refused === []) {
			self::markTestSkipped('The zlib.* and bzip2.* filters require zlib or bz2.');
		}
		foreach ($refused as [$name, $params]) {
			$resource = fopen('php://memory', 'w+');
			try {
				fwrite($resource, 'abc');
				self::assertFalse(TStreamFilter::attach($resource, $name, STREAM_FILTER_WRITE, $params), $name);
				fwrite($resource, 'def');
				rewind($resource);
				self::assertSame('abcdef', stream_get_contents($resource), $name . ': the refused filter writes no bytes.');
			} finally {
				fclose($resource);
			}
		}
	}

	public function testAttachOfABuiltInFilterWithAcceptedParametersFiltersTheStream()
	{
		if (!extension_loaded('zlib')) {
			self::markTestSkipped('The zlib.deflate filter requires zlib.');
		}
		$resource = fopen('php://memory', 'w+');
		try {
			$filter = TStreamFilter::attach($resource, 'zlib.deflate', STREAM_FILTER_WRITE, ['level' => 9]);
			self::assertIsResource($filter);
			fwrite($resource, 'payload');
			self::assertTrue(stream_filter_remove($filter));
			rewind($resource);
			self::assertSame('payload', gzinflate(stream_get_contents($resource)));
		} finally {
			fclose($resource);
		}
	}

	public function testAttachPrependsAndAppends()
	{
		$s = TStream::fromMemory();
		try {
			$prepended = TStreamFilter::attach($s->getResource(), 'prado.test.rot13', STREAM_FILTER_WRITE, null, true);
			self::assertIsResource($prepended);
			fwrite($s->getResource(), 'abc');
			self::assertTrue(stream_filter_remove($prepended));
			self::assertSame('nop', (string) $s);
		} finally {
			$s->close();
		}
	}

	public function testAttachPassesAnotherWarningToThePreviousHandler()
	{
		TNoticeTestFilter::registerOnce();
		$s = TStream::fromMemory();
		try {
			TStreamFilter::attach($s->getResource(), TNoticeTestFilter::getFilterName(), STREAM_FILTER_WRITE);
			self::fail('The PRADO error handler throws for a warning attach() does not own.');
		} catch (TPhpErrorException $e) {
			self::assertStringContainsString('prado test notice', $e->getMessage());
		} finally {
			$s->close();
		}
	}

	public function testAttachReturnsTheFilterWhenThePreviousHandlerDeclinesAnotherWarning()
	{
		TNoticeTestFilter::registerOnce();
		$s = TStream::fromMemory();
		$seen = [];
		set_error_handler(static function (int $errno, string $errstr) use (&$seen): bool {
			$seen[] = $errstr;
			return false;
		});
		try {
			$filter = @TStreamFilter::attach($s->getResource(), TNoticeTestFilter::getFilterName(), STREAM_FILTER_WRITE);
		} finally {
			restore_error_handler();
		}
		try {
			self::assertSame(['prado test notice'], $seen, 'The previous handler receives the warning.');
			self::assertIsResource($filter, 'A warning from elsewhere does not refuse the filter.');
		} finally {
			$s->close();
		}
	}

	public function testAttachWithoutAPreviousHandlerReturnsTheFilter()
	{
		TNoticeTestFilter::registerOnce();
		$s = TStream::fromMemory();
		set_error_handler(null);
		try {
			$filter = @TStreamFilter::attach($s->getResource(), TNoticeTestFilter::getFilterName(), STREAM_FILTER_WRITE);
		} finally {
			restore_error_handler();
		}
		try {
			self::assertIsResource($filter, 'PHP handles a warning attach() does not own.');
		} finally {
			$s->close();
		}
	}

	public function testRemoveAcceptsARawResourceAndRejectsOtherValues()
	{
		$s = TStream::fromMemory();
		try {
			$filter = TStreamFilter::attach($s->getResource(), 'prado.test.rot13', STREAM_FILTER_WRITE);
			self::assertTrue(TStreamFilter::remove($filter));
			self::assertFalse(TStreamFilter::remove($filter), 'A removed filter resource is no longer a resource.');
			self::assertFalse(TStreamFilter::remove('not a filter'));
			self::assertFalse(TStreamFilter::remove(null));
		} finally {
			$s->close();
		}
	}

	public function testFilterWhoseCreateThrowsIsNotAttachedAndTheExceptionIsRethrown(): void
	{
		TRefusingTestFilter::registerOnce();
		foreach (['appendFilter', 'prependFilter'] as $method) {
			$stream = TStream::fromString('payload');
			try {
				$stream->{$method}('prado.test.refusing', STREAM_FILTER_READ);
				self::fail('The filter\'s exception must reach the caller.');
			} catch (\InvalidArgumentException $e) {
				self::assertSame('prado.test.refusing needs a prefix', $e->getMessage());
			}
			self::assertSame([], $stream->getFilters());
			self::assertSame('payload', $stream->getContents(), 'The refused filter is not on the stream.');
		}

		$stream = TStream::fromString('payload');
		self::assertNotFalse($stream->appendFilter('prado.test.refusing', STREAM_FILTER_READ, ['prefix' => '>']));
		self::assertSame('>payload', $stream->getContents());
	}

	public function testAttachOnAResourceRethrowsTheRefusalOfAWriteFilter(): void
	{
		TRefusingTestFilter::registerOnce();
		$resource = fopen('php://memory', 'w+');
		try {
			TStreamFilter::attach($resource, 'prado.test.refusing', STREAM_FILTER_WRITE);
			self::fail('The filter\'s exception must reach the caller.');
		} catch (\InvalidArgumentException) {
		}
		fwrite($resource, 'payload');
		rewind($resource);
		self::assertSame('payload', stream_get_contents($resource));
		fclose($resource);
	}
}

/**
 * Concrete filter that rot13-transforms bytes, for exercising the base.
 */
class TRot13TestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.rot13';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = str_rot13($bucket->data);
		$bucket->datalen = strlen($bucket->data);
		return PSFS_PASS_ON;
	}
}

/**
 * Filter with a non-default mode that records its create/close lifecycle and parameters.
 */
class TLifecycleTestFilter extends TStreamFilter
{
	public static int $created = 0;
	public static int $closed = 0;
	public static mixed $seenParams = null;

	public static function getFilterName(): string
	{
		return 'prado.test.lifecycle';
	}

	public static function getDefaultMode(): int
	{
		return STREAM_FILTER_WRITE;
	}

	public function onCreate(): bool
	{
		self::$created++;
		self::$seenParams = $this->params;
		return true;
	}

	public function onClose(): void
	{
		self::$closed++;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = strtoupper($bucket->data);
		return PSFS_PASS_ON;
	}
}

/**
 * Filter that aborts the brigade, to exercise the PSFS_ERR_FATAL path.
 */
class TFatalTestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.fatal';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_ERR_FATAL;
	}
}

/**
 * Filter whose onCreate() raises a user notice, for the warnings attach() passes on.
 */
class TNoticeTestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.notice';
	}

	public function onCreate(): bool
	{
		trigger_error('prado test notice', E_USER_NOTICE);
		return true;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_PASS_ON;
	}
}

/**
 * Filter that refuses to be created without a 'prefix' parameter by throwing from create().
 */
class TRefusingTestFilter extends TStreamFilter
{
	private string $_prefix;

	public static function getFilterName(): string
	{
		return 'prado.test.refusing';
	}

	protected function create(): bool
	{
		if (!is_array($this->params) || !isset($this->params['prefix'])) {
			throw new \InvalidArgumentException('prado.test.refusing needs a prefix');
		}
		$this->_prefix = $this->params['prefix'];
		return true;
	}

	protected function convert(object $bucket, bool $closing): int
	{
		if ($bucket->datalen > 0) {
			$bucket->data = $this->_prefix . $bucket->data;
			$this->_prefix = '';
			$bucket->datalen = strlen($bucket->data);
		}
		return PSFS_PASS_ON;
	}
}

/** Upper-cases bytes under a name {@see TReverseSharedTestFilter} also claims. */
class TUpperSharedTestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.shared';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = strtoupper($bucket->data);
		return PSFS_PASS_ON;
	}
}

/** Reverses bytes under the name {@see TUpperSharedTestFilter} claims. */
class TReverseSharedTestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.shared';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = strrev($bucket->data);
		return PSFS_PASS_ON;
	}
}

/** Keeps the name of {@see TRot13TestFilter}. */
class TRot13ChildTestFilter extends TRot13TestFilter
{
}

/** Passes bytes through; {@see TOverrideChildTestFilter} overrides it. */
class TOverrideParentTestFilter extends TStreamFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.override';
	}

	protected function convert(object $bucket, bool $closing): int
	{
		return PSFS_PASS_ON;
	}
}

/** Reverses bytes under the name of its parent. */
class TOverrideChildTestFilter extends TOverrideParentTestFilter
{
	protected function convert(object $bucket, bool $closing): int
	{
		$bucket->data = strrev($bucket->data);
		return PSFS_PASS_ON;
	}
}
