<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for the platform paths of {@see \Prado\IO\TTarFileExtractor}: the Windows
 * path handling selected by {@see TTarFileExtractor::isSystemWindows()} and the
 * decompression by a command line tool.
 *
 * {@see TTarPlatformTestExtractor} selects the platform the extractor sees and the
 * directory of its temporary files.
 */
class TTarFileExtractorPlatformTest extends TestCase
{
	private string $base = '';

	protected function setUp(): void
	{
		$this->base = sys_get_temp_dir() . '/prado_tar_platform_' . uniqid();
		mkdir($this->base . '/temp', 0o777, true);
		mkdir($this->base . '/dest', 0o777, true);
		TTarPlatformTestExtractor::$tempDir = $this->base . '/temp';
	}

	protected function tearDown(): void
	{
		TTarPlatformTestExtractor::$windows = null;
		TTarPlatformTestExtractor::$tempDir = null;
		$this->removeDirectory($this->base);
	}

	private function removeDirectory(string $dir): void
	{
		if (!is_dir($dir) || is_link($dir)) {
			return;
		}
		@chmod($dir, 0o777);
		foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
			$path = $dir . '/' . $file;
			if (is_link($path) || !is_dir($path)) {
				unlink($path);
			} else {
				$this->removeDirectory($path);
			}
		}
		rmdir($dir);
	}

	/**
	 * Lists the temporary files the extractor left.
	 * @return string[] The file names.
	 */
	private function tempFiles(): array
	{
		return array_values(array_diff(scandir($this->base . '/temp'), ['.', '..']));
	}

	private function skipWhenRoot(): void
	{
		if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
			$this->markTestSkipped('The superuser reads a file without permissions.');
		}
	}

	public function testCliOutputThatCannotBeOpenedIsRemoved()
	{
		if (PHP_OS_FAMILY === 'Windows') {
			$this->markTestSkipped('Windows ignores the umask that makes the output unreadable.');
		}
		$this->skipWhenRoot();
		if (trim((string) shell_exec('command -v xzdec || command -v xz')) === '') {
			$this->markTestSkipped('Neither the xzdec nor the xz command is available.');
		}
		$extractor = new TTarPlatformTestExtractor(__DIR__ . '/data/test_xz.tar.xz');
		$umask = umask(0o777);
		try {
			$extractor->extract($this->base . '/dest');
			$this->fail('A decompressed tar without read permission was opened.');
		} catch (\Exception $e) {
			$this->assertStringStartsWith('Unable to open CLI-decompressed LZMA in read binary mode', $e->getMessage());
		} finally {
			umask($umask);
		}
		$this->assertSame([], $this->tempFiles(), 'The decompressed tar is removed.');
	}

	public function testWindowsHookTranslatesPaths()
	{
		TTarPlatformTestExtractor::$windows = true;
		$extractor = new TTarPlatformTestExtractor('archive.tar');
		self::assertSame('/dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub'));
		self::assertSame('C:/dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub', false));
		self::assertSame('dir/sub', PradoUnit::invoke($extractor, '_translateWinPath', 'dir\\sub'));
	}

	public function testUnixLeavesPathsUnchanged()
	{
		TTarPlatformTestExtractor::$windows = false;
		$extractor = new TTarPlatformTestExtractor('archive.tar');
		self::assertSame('C:\\dir\\sub', PradoUnit::invoke($extractor, '_translateWinPath', 'C:\\dir\\sub'));
	}
}

/**
 * A TTarFileExtractor whose platform is chosen by the test.
 */
class TTarPlatformTestExtractor extends TTarFileExtractor
{
	/** @var ?bool Whether the extractor sees Windows; null uses the real platform. */
	public static ?bool $windows = null;

	/** @var ?string The directory of temporary files; null uses the default. */
	public static ?string $tempDir = null;

	protected function _local_temp_directory(?string $p_tempDir = null): string
	{
		return self::$tempDir ?? parent::_local_temp_directory($p_tempDir);
	}

	protected static function isSystemWindows(): bool
	{
		return self::$windows ?? parent::isSystemWindows();
	}
}
