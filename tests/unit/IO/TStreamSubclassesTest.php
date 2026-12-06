<?php

namespace Prado\Test\Unit\IO;

use Prado\Exceptions\TIOException;
use Prado\IO\TFileStream;
use Prado\IO\TInputStream;
use Prado\IO\TMemoryStream;
use Prado\IO\TOutputStream;
use Prado\IO\TStdErrStream;
use Prado\IO\TStdInStream;
use Prado\IO\TStdOutStream;
use Prado\IO\TStream;
use Prado\IO\TTempStream;

/**
 * Smoke tests for the concrete {@see \Prado\IO\TStream} subclasses: each fixes a URI,
 * a capability set, and a resource-ownership policy.
 */
class TStreamSubclassesTest extends \PHPUnit\Framework\TestCase
{
	/** A URI of a wrapper that is not registered. */
	public const NO_WRAPPER = 'prado-no-such-wrapper://stream';

	public function testMemoryStreamRoundTrips()
	{
		$s = new TMemoryStream();
		self::assertInstanceOf(TStream::class, $s);
		self::assertSame('php://memory', TMemoryStream::URI);
		self::assertTrue($s->isReadable() && $s->isWritable() && $s->isSeekable());
		self::assertTrue($s->getOwnsResource(), 'A memory stream owns its handle.');
		$s->write('round');
		$s->rewind();
		self::assertSame('round', $s->getContents());
		$s->close();
	}

	public function testTempStreamRoundTrips()
	{
		$s = new TTempStream();
		self::assertSame('php://temp', TTempStream::URI);
		self::assertTrue($s->isReadable() && $s->isWritable() && $s->isSeekable());
		self::assertTrue($s->getOwnsResource());
		$s->write('trip');
		$s->rewind();
		self::assertSame('trip', $s->getContents());
		$s->close();
	}

	public function testFileStreamRoundTrips()
	{
		$path = tempnam(sys_get_temp_dir(), 'fs');
		try {
			$w = new TFileStream($path, 'wb');
			self::assertTrue($w->getOwnsResource(), 'A file stream owns its handle.');
			self::assertSame(5, $w->write('bytes'));
			$w->close();

			$r = new TFileStream($path, 'rb');
			self::assertTrue($r->isReadable());
			self::assertFalse($r->isWritable(), 'Opened "rb", the file stream is read-only.');
			self::assertSame('bytes', $r->getContents());
			$r->close();
		} finally {
			@unlink($path);
		}
	}

	public function testInputStreamIsReadOnly()
	{
		$s = new TInputStream();
		self::assertSame('php://input', TInputStream::URI);
		self::assertTrue($s->isReadable());
		self::assertFalse($s->isWritable(), 'php://input is read-only.');
		$s->close();
	}

	public function testOutputStreamIsWriteOnlyAndFlushable()
	{
		$s = new TOutputStream();
		self::assertSame('php://output', TOutputStream::URI);
		self::assertFalse($s->isReadable());
		self::assertTrue($s->isWritable(), 'php://output is write-only.');
		self::assertTrue(method_exists($s, 'flush'), 'TOutputStream is flushable.');
		$s->close();
	}

	/**
	 * STDIN is readable and STDOUT and STDERR are writable on any descriptor.  The other
	 * capability follows the descriptor the run was started with, which
	 * {@see TStreamPresetsTest::testStdStreamCapabilitiesFollowTheDescriptor()} checks.
	 */
	public function testStdStreamsCapabilitiesAndNonOwning()
	{
		$cases = [
			[new TStdInStream(), TStdInStream::URI, 'php://stdin', 'isReadable'],
			[new TStdOutStream(), TStdOutStream::URI, 'php://stdout', 'isWritable'],
			[new TStdErrStream(), TStdErrStream::URI, 'php://stderr', 'isWritable'],
		];
		foreach ($cases as [$s, $uri, $expectedUri, $capability]) {
			self::assertSame($expectedUri, $uri);
			self::assertTrue($s->$capability(), "{$uri} {$capability}");
			self::assertFalse($s->getOwnsResource(), "{$uri} is non-owning (never closes the process handle).");
		}
	}

	public static function unopenableProvider(): array
	{
		return [
			'memory' => [TStreamSubclassesTestMemoryStream::class],
			'temp' => [TStreamSubclassesTestTempStream::class],
			'input' => [TStreamSubclassesTestInputStream::class],
			'output' => [TStreamSubclassesTestOutputStream::class],
			'stdin' => [TStreamSubclassesTestStdInStream::class],
			'stdout' => [TStreamSubclassesTestStdOutStream::class],
			'stderr' => [TStreamSubclassesTestStdErrStream::class],
		];
	}

	/**
	 * @dataProvider unopenableProvider
	 */
	public function testUnopenableUriThrows(string $class)
	{
		try {
			new $class();
			self::fail("{$class} opened an unregistered wrapper.");
		} catch (TIOException $e) {
			self::assertStringContainsString(self::NO_WRAPPER, $e->getMessage());
		}
	}

	public function testFileStreamWithAContext()
	{
		$path = tempnam(sys_get_temp_dir(), 'prado-fstream');
		file_put_contents($path, 'context');
		try {
			$s = new TFileStream($path, 'rb', false, stream_context_create());
			self::assertSame('context', $s->getContents());
			$s->close();
			self::expectException(TIOException::class);
			new TFileStream($path . '.missing', 'rb', false, stream_context_create());
		} finally {
			@unlink($path);
		}
	}
}

class TStreamSubclassesTestMemoryStream extends TMemoryStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestTempStream extends TTempStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestInputStream extends TInputStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestOutputStream extends TOutputStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestStdInStream extends TStdInStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestStdOutStream extends TStdOutStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}

class TStreamSubclassesTestStdErrStream extends TStdErrStream
{
	public const URI = TStreamSubclassesTest::NO_WRAPPER;
}
