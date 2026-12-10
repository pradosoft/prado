<?php

namespace Prado\Test\Unit\IO\Util;

use Prado\Exceptions\TIOException;
use Prado\IO\Util\TStreamWrapper;

class TStreamWrapperTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		TFixedTestWrapper::registerOnce();
	}

	protected function tearDown(): void
	{
		// Stream wrappers are process-global; unregister so they do not leak across the suite.
		foreach (['prado-test-fixed', 'prado-test-url'] as $protocol) {
			if (in_array($protocol, stream_get_wrappers(), true)) {
				stream_wrapper_unregister($protocol);
			}
		}
	}

	public function testRegisteredAndReadable()
	{
		self::assertContains('prado-test-fixed', TStreamWrapper::getRegisteredWrappers());
		self::assertSame('fixed-content', file_get_contents('prado-test-fixed://anything'));
	}

	public function testFopenReadSeek()
	{
		$h = fopen('prado-test-fixed://x', 'r');
		self::assertSame('fixed', fread($h, 5));
		self::assertSame(5, ftell($h));
		self::assertSame(0, fseek($h, 0));
		self::assertSame('fixed-content', stream_get_contents($h));
		fclose($h);
	}

	public function testRegisterDuplicateThrows()
	{
		$this->expectException(TIOException::class);
		TFixedTestWrapper::register();   // already registered by setUp
	}

	public function testUnregisterAndRestore()
	{
		self::assertTrue(TFixedTestWrapper::unregister());
		self::assertNotContains('prado-test-fixed', TStreamWrapper::getRegisteredWrappers());
		TFixedTestWrapper::registerOnce();   // restore for other tests
		self::assertContains('prado-test-fixed', TStreamWrapper::getRegisteredWrappers());
	}

	public function testEmptyProtocolRegisterThrows()
	{
		$this->expectException(TIOException::class);
		TStreamWrapper::register('');
	}

	public function testAnInvalidProtocolThrowsRegistrationFailed()
	{
		try {
			TFixedTestWrapper::register('bad protocol!');
			self::fail('PHP rejects a protocol with a space and punctuation.');
		} catch (TIOException $e) {
			self::assertSame('streamwrapper_registration_failed', $e->getErrorCode());
		}
		self::assertNotContains('bad protocol!', TStreamWrapper::getRegisteredWrappers());
	}

	public function testUnregisterOfAnUnknownProtocolReturnsFalse()
	{
		self::assertFalse(TFixedTestWrapper::unregister('prado-test-never-registered'));
	}

	public function testRestoreOfAnUnknownProtocolReturnsFalse()
	{
		self::assertFalse(TFixedTestWrapper::restore('prado-test-never-registered'));
		self::assertFalse(TFixedTestWrapper::restore(), 'A custom protocol has no built-in to restore.');
	}

	public function testRestoreReinstatesABuiltInProtocol()
	{
		self::assertContains('data', TStreamWrapper::getRegisteredWrappers());
		self::assertTrue(TFixedTestWrapper::unregister('data'));
		try {
			self::assertNotContains('data', TStreamWrapper::getRegisteredWrappers());
		} finally {
			self::assertTrue(TFixedTestWrapper::restore('data'));
		}
		self::assertSame('abc', file_get_contents('data://text/plain,abc'));
	}

	public function testSetBlockingOnAWrapperStreamReturnsFalse()
	{
		// PHP passes null for the unused third argument of STREAM_OPTION_BLOCKING.
		$h = fopen('prado-test-fixed://x', 'r');
		try {
			self::assertFalse(stream_set_blocking($h, true), 'The default stream_set_option() reports the option unsupported.');
		} finally {
			fclose($h);
		}
	}

	public function testRegisterOnceIsIdempotent()
	{
		TFixedTestWrapper::registerOnce();   // setUp already registered; this is a no-op
		TFixedTestWrapper::registerOnce();
		self::assertContains('prado-test-fixed', TStreamWrapper::getRegisteredWrappers());
	}

	public function testTheBaseHasNoDefaultProtocol()
	{
		self::assertSame('', TStreamWrapper::getDefaultProtocol());
		self::assertSame(0, TStreamWrapper::getDefaultFlags());
	}

	public function testRegisterOnceOfAnEmptyProtocolDoesNothing()
	{
		$before = TStreamWrapper::getRegisteredWrappers();
		TFixedTestWrapper::registerOnce('');
		self::assertSame($before, TStreamWrapper::getRegisteredWrappers());
	}

	public function testRegisterOnceRegistersANewProtocol()
	{
		self::assertTrue(TFixedTestWrapper::unregister());
		TFixedTestWrapper::registerOnce();
		self::assertContains('prado-test-fixed', TStreamWrapper::getRegisteredWrappers());
	}

	public function testOptionalHooksReportUnsupported()
	{
		$wrapper = new TFixedTestWrapper();
		self::assertTrue($wrapper->stream_flush());
		self::assertFalse($wrapper->stream_cast(STREAM_CAST_AS_STREAM));
		self::assertFalse($wrapper->stream_lock(LOCK_SH));
		self::assertFalse($wrapper->stream_set_option(STREAM_OPTION_BLOCKING, 1, 0));
		self::assertFalse($wrapper->stream_truncate(0));
		self::assertFalse($wrapper->stream_metadata('prado-test-fixed://x', STREAM_META_TOUCH, []));
		self::assertFalse($wrapper->dir_opendir('prado-test-fixed://dir', 0));
		self::assertFalse($wrapper->mkdir('prado-test-fixed://dir', 0o777, 0));
		self::assertFalse($wrapper->rename('prado-test-fixed://a', 'prado-test-fixed://b'));
		self::assertFalse($wrapper->rmdir('prado-test-fixed://dir', 0));
		self::assertFalse($wrapper->unlink('prado-test-fixed://x'));
		self::assertFalse($wrapper->url_stat('prado-test-fixed://x', STREAM_URL_STAT_QUIET));
	}

	public function testUnsupportedOperationsFailThroughPhp()
	{
		self::assertFalse(@file_exists('prado-test-fixed://x'), 'url_stat reports no file.');
		self::assertFalse(@unlink('prado-test-fixed://x'), 'unlink is unsupported.');
		self::assertFalse(@mkdir('prado-test-fixed://dir'), 'mkdir is unsupported.');
		self::assertFalse(@rmdir('prado-test-fixed://dir'), 'rmdir is unsupported.');
		self::assertFalse(@rename('prado-test-fixed://a', 'prado-test-fixed://b'), 'rename is unsupported.');
		self::assertFalse(@opendir('prado-test-fixed://dir'), 'dir_opendir is unsupported.');
		$h = fopen('prado-test-fixed://x', 'r');
		try {
			self::assertFalse(flock($h, LOCK_SH), 'stream_lock is unsupported.');
			self::assertFalse(@ftruncate($h, 0), 'stream_truncate is unsupported.');
		} finally {
			fclose($h);
		}
	}

	public function testWriteAndUrlFlags()
	{
		// Registers with STREAM_IS_URL and exercises stream_write.
		TUrlTestWrapper::registerOnce();
		self::assertContains('prado-test-url', TStreamWrapper::getRegisteredWrappers());
		$h = fopen('prado-test-url://x', 'w');
		self::assertSame(4, fwrite($h, 'data'), 'stream_write is invoked.');
		fclose($h);
		self::assertTrue(TUrlTestWrapper::unregister());
	}
}

/**
 * Minimal read-only wrapper serving a fixed string, for exercising the base.
 */
class TFixedTestWrapper extends TStreamWrapper
{
	private string $_data = 'fixed-content';
	private int $_pos = 0;

	public static function getDefaultProtocol(): string
	{
		return 'prado-test-fixed';
	}

	public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
	{
		$this->_pos = 0;
		return true;
	}

	public function stream_read(int $count): string|false
	{
		$chunk = substr($this->_data, $this->_pos, $count);
		$this->_pos += strlen($chunk);
		return $chunk;
	}

	public function stream_write(string $data): int
	{
		return 0;
	}

	public function stream_tell(): int
	{
		return $this->_pos;
	}

	public function stream_eof(): bool
	{
		return $this->_pos >= strlen($this->_data);
	}

	public function stream_seek(int $offset, int $whence = SEEK_SET): bool
	{
		$this->_pos = $offset;
		return true;
	}

	public function stream_stat(): array|false
	{
		return [];
	}
}

/**
 * Write-accepting wrapper registered with STREAM_IS_URL, for exercising flags and writes.
 */
class TUrlTestWrapper extends TStreamWrapper
{
	public static function getDefaultProtocol(): string
	{
		return 'prado-test-url';
	}

	public static function getDefaultFlags(): int
	{
		return STREAM_IS_URL;
	}

	public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
	{
		return true;
	}

	public function stream_read(int $count): string|false
	{
		return '';
	}

	public function stream_write(string $data): int
	{
		return strlen($data);
	}

	public function stream_tell(): int
	{
		return 0;
	}

	public function stream_eof(): bool
	{
		return true;
	}

	public function stream_seek(int $offset, int $whence = SEEK_SET): bool
	{
		return true;
	}

	public function stream_stat(): array|false
	{
		return [];
	}
}
