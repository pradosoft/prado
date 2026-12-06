<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\Harness\IO\TarTestHelper;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for the remote-archive download of {@see \Prado\IO\TTarFileExtractor}.
 *
 * PHP's built-in web server serves a temporary document root on 127.0.0.1; the
 * tests never reach the network.  A test is skipped when the server cannot start.
 */
class TTarFileExtractorDownloadTest extends TestCase
{
	/** @var mixed The web server process. */
	private static $server = null;

	private static int $port = 0;

	private static string $docRoot = '';

	private string $dest = '';

	public static function setUpBeforeClass(): void
	{
		self::$docRoot = sys_get_temp_dir() . '/prado_tar_dl_root_' . uniqid();
		mkdir(self::$docRoot, 0o777, true);
		$socket = @stream_socket_server('tcp://127.0.0.1:0');
		if (!$socket) {
			return;
		}
		$name = (string) stream_socket_get_name($socket, false);
		fclose($socket);
		self::$port = (int) substr($name, strrpos($name, ':') + 1);
		$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
		$descriptors = [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']];
		$proc = @proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$port, '-t', self::$docRoot], $descriptors, $pipes);
		if (!is_resource($proc)) {
			return;
		}
		self::$server = $proc;
		for ($i = 0; $i < 60; $i++) {
			$fp = @fsockopen('127.0.0.1', self::$port, $errno, $errstr, 0.1);
			if ($fp) {
				fclose($fp);
				return;
			}
			usleep(50_000);
		}
		self::tearDownAfterClass();
	}

	public static function tearDownAfterClass(): void
	{
		if (self::$server !== null) {
			proc_terminate(self::$server);
			for ($i = 0; $i < 20 && !empty(proc_get_status(self::$server)['running']); $i++) {
				usleep(50_000);
			}
			if (!empty(proc_get_status(self::$server)['running'])) {
				proc_terminate(self::$server, 9);
			}
			proc_close(self::$server);
			self::$server = null;
		}
		self::removeDirectory(self::$docRoot);
	}

	protected function setUp(): void
	{
		if (self::$server === null) {
			$this->markTestSkipped('The local web server is not available.');
		}
		$this->dest = sys_get_temp_dir() . '/prado_tar_dl_' . uniqid();
		mkdir($this->dest, 0o777, true);
	}

	protected function tearDown(): void
	{
		if ($this->dest !== '') {
			self::removeDirectory($this->dest);
		}
	}

	private static function removeDirectory(string $dir): void
	{
		if (!is_dir($dir) || is_link($dir)) {
			return;
		}
		foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
			$path = $dir . '/' . $file;
			if (is_link($path) || !is_dir($path)) {
				unlink($path);
			} else {
				self::removeDirectory($path);
			}
		}
		rmdir($dir);
	}

	/**
	 * Places a file in the document root and returns its URL.
	 */
	private static function serve(string $name, string $content): string
	{
		file_put_contents(self::$docRoot . '/' . $name, $content);
		return 'http://127.0.0.1:' . self::$port . '/' . $name;
	}

	public function testDownloadKeepsAChunkOfZero()
	{
		$extractor = new TTarFileExtractor(self::serve('zero.bin', '0'));
		$extractor->setRetainTempFile(true);
		PradoUnit::invoke($extractor, '_openRead');
		$this->assertSame('0', file_get_contents($extractor->getTempPath()));
		PradoUnit::invoke($extractor, '_close', true);
	}

	public function testMissingRemoteArchiveIsRefused()
	{
		$url = 'http://127.0.0.1:' . self::$port . '/missing.tar';
		$extractor = new TTarFileExtractor($url);
		try {
			$extractor->extract($this->dest);
			$this->fail('A missing remote archive was extracted.');
		} catch (\Exception $e) {
			$this->assertSame("Unable to open in read mode '{$url}'", $e->getMessage());
		}
		$this->assertNull($extractor->getTempPath());
	}

	public function testDownloadThatCannotBeWrittenIsRefused()
	{
		$extractor = new TTarDownloadTestExtractor(self::serve('archive.tar', TarTestHelper::archive([TarTestHelper::entry('a.txt', 'A')])));
		TTarDownloadTestExtractor::$tempDir = $this->dest . '/missing';
		try {
			$extractor->extract($this->dest);
			$this->fail('A download without a temporary file was extracted.');
		} catch (\Exception $e) {
			$this->assertStringStartsWith("Unable to open in write mode '{$this->dest}/missing" . DIRECTORY_SEPARATOR, $e->getMessage());
		} finally {
			TTarDownloadTestExtractor::$tempDir = null;
		}
		$this->assertSame([], array_values(array_diff(scandir($this->dest), ['.', '..'])));
	}

	public function testManifestOfACorruptDownloadKeepsTheDownload()
	{
		$extractor = new TTarFileExtractor(self::serve('corrupt.tar', str_repeat('x', 100)));
		try {
			$extractor->getManifest();
			$this->fail('A corrupt archive was read.');
		} catch (\Exception $e) {
			$this->assertSame('Invalid block size : 100', $e->getMessage());
		}
		$temp = $extractor->getTempPath();
		$this->assertNotNull($temp);
		$this->assertFileExists($temp, 'The download is kept for the next read.');
		$this->assertTrue($extractor->clearTempFile());
		$this->assertFileDoesNotExist($temp);
	}
}

/**
 * A TTarFileExtractor whose temporary files go to a directory chosen by the test.
 */
class TTarDownloadTestExtractor extends TTarFileExtractor
{
	/** @var ?string The directory of temporary files; null uses the default. */
	public static ?string $tempDir = null;

	protected function _local_temp_directory(?string $p_tempDir = null): string
	{
		return self::$tempDir ?? parent::_local_temp_directory($p_tempDir);
	}
}
