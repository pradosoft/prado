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
		TTarPlatformTestExtractor::$extensions = null;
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

	/**
	 * Returns the path of a real command, or skips the test.
	 */
	private function realCommand(string $name): string
	{
		$path = trim((string) shell_exec('command -v ' . escapeshellarg($name)));
		if ($path === '') {
			$this->markTestSkipped("The {$name} command is not available.");
		}
		return $path;
	}

	/**
	 * Creates a directory of shell-script commands, with a `which` and a `where` that
	 * find only these commands, and returns it.
	 * @param array<string, string> $scripts The script body of each command, by name.
	 */
	private function stubCommands(array $scripts): string
	{
		$bin = $this->base . '/bin';
		mkdir($bin);
		$finder = '[ -x "' . $bin . '/$1" ] && echo "' . $bin . '/$1"';
		$scripts += ['which' => $finder, 'where' => $finder];
		foreach ($scripts as $name => $body) {
			file_put_contents("{$bin}/{$name}", "#!/bin/sh\n{$body}\n");
			chmod("{$bin}/{$name}", 0o755);
		}
		return $bin;
	}

	/**
	 * Extracts an archive with only the stub commands on the PATH, from the base
	 * directory, where a Windows lookup's `2>NUL` writes.
	 * @return mixed The result of extract().
	 */
	private function extractWithCommands(TTarPlatformTestExtractor $extractor, string $bin): mixed
	{
		$path = getenv('PATH');
		$cwd = getcwd();
		putenv('PATH=' . $bin);
		chdir($this->base);
		try {
			return $extractor->extract($this->base . '/dest');
		} finally {
			chdir($cwd);
			putenv('PATH=' . $path);
		}
	}

	private function skipOnWindows(): void
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('The command stubs are POSIX shell scripts.');
		}
	}

	public static function cliArchiveProvider(): array
	{
		return [
			'gzip, first candidate' => ['test_gzip.tar.gz', 'gzip', 'gunzip', 'exec %s -dc "$2"', 'gzip_content.txt'],
			'gzip, second candidate' => ['test_gzip.tar.gz', 'gzip', 'gzip', 'exec %s "$@"', 'gzip_content.txt'],
			'bzip2, first candidate' => ['test_bzip2.tar.bz2', 'bzip2', 'bunzip2', 'exec %s -dc "$2"', 'bzip2_content.txt'],
			'bzip2, second candidate' => ['test_bzip2.tar.bz2', 'bzip2', 'bzip2', 'exec %s "$@"', 'bzip2_content.txt'],
			'lzma, xzdec without flags' => ['test_xz.tar.xz', 'xz', 'xzdec', 'exec %s -dc "$1"', 'xz_content.txt'],
			'lzma, xz' => ['test_xz.tar.xz', 'xz', 'xz', 'exec %s "$@"', 'xz_content.txt'],
		];
	}

	/**
	 * @dataProvider cliArchiveProvider
	 */
	public function testArchiveWithoutExtensionIsDecompressedByACommand(string $archive, string $real, string $stub, string $body, string $file)
	{
		$this->skipOnWindows();
		$bin = $this->stubCommands([$stub => sprintf($body, escapeshellarg($this->realCommand($real)))]);
		TTarPlatformTestExtractor::$extensions = false;
		foreach ([false, true] as $windows) {
			TTarPlatformTestExtractor::$windows = $windows;
			$extractor = new TTarPlatformTestExtractor(__DIR__ . '/data/' . $archive);
			$this->assertTrue($this->extractWithCommands($extractor, $bin));
			$this->assertFileExists($this->base . '/dest/' . $file);
			$this->assertSame([], $this->tempFiles(), 'The decompressed tar is removed.');
			$this->assertNull($extractor->getTempPath());
		}
	}

	public static function noCommandProvider(): array
	{
		return [
			'gzip' => ['test_gzip.tar.gz', 'CLI decompression of gzip requires one of: gunzip, gzip'],
			'bzip2' => ['test_bzip2.tar.bz2', 'CLI decompression of bzip2 requires one of: bunzip2, bzip2'],
			'lzma' => ['test_xz.tar.xz', 'CLI decompression of LZMA/xz requires one of: xzdec, xz'],
		];
	}

	/**
	 * @dataProvider noCommandProvider
	 */
	public function testArchiveWithoutExtensionOrCommandIsRefused(string $archive, string $message)
	{
		$this->skipOnWindows();
		$bin = $this->stubCommands([]);
		TTarPlatformTestExtractor::$extensions = false;
		foreach ([false, true] as $windows) {
			TTarPlatformTestExtractor::$windows = $windows;
			$extractor = new TTarPlatformTestExtractor(__DIR__ . '/data/' . $archive);
			try {
				$this->extractWithCommands($extractor, $bin);
				$this->fail('An archive was extracted without a command.');
			} catch (\Exception $e) {
				$this->assertSame($message, $e->getMessage());
			}
		}
	}

	public static function failingCommandProvider(): array
	{
		return [
			'command fails' => ['echo partial; exit 3', 'Unable to decompress archive via CLI: command failed (exit 3)'],
			'no output' => ['exit 0', 'Unable to decompress archive via CLI: no output written to '],
		];
	}

	/**
	 * @dataProvider failingCommandProvider
	 */
	public function testFailingCommandLeavesNoTempFile(string $body, string $message)
	{
		$this->skipOnWindows();
		$bin = $this->stubCommands(['gunzip' => $body]);
		TTarPlatformTestExtractor::$extensions = false;
		$extractor = new TTarPlatformTestExtractor(__DIR__ . '/data/test_gzip.tar.gz');
		try {
			$this->extractWithCommands($extractor, $bin);
			$this->fail('A failed decompression was extracted.');
		} catch (\Exception $e) {
			$this->assertStringStartsWith($message, $e->getMessage());
		}
		$this->assertSame([], $this->tempFiles());
		$this->assertFileExists(__DIR__ . '/data/test_gzip.tar.gz', 'The archive is kept.');
	}

	public function testDecompressExtensionOfEachCompression()
	{
		$extractor = new TTarFileExtractor('archive.tar');
		$this->assertSame(function_exists('gzopen'), PradoUnit::invoke($extractor, '_hasDecompressExtension', TTarFileExtractor::COMPRESSION_GZIP));
		$this->assertSame(function_exists('bzopen'), PradoUnit::invoke($extractor, '_hasDecompressExtension', TTarFileExtractor::COMPRESSION_BZIP2));
		$this->assertFalse(PradoUnit::invoke($extractor, '_hasDecompressExtension', TTarFileExtractor::COMPRESSION_LZMA));
	}

	public function testLocalTempDirectoryOfAGivenDirectory()
	{
		$extractor = new TTarFileExtractor('archive.tar');
		$this->assertSame($this->base, PradoUnit::invoke($extractor, '_local_temp_directory', $this->base));
		$this->assertSame(sys_get_temp_dir(), PradoUnit::invoke($extractor, '_local_temp_directory'));
		$this->assertStringStartsWith($this->base . DIRECTORY_SEPARATOR . 'pre', PradoUnit::invoke($extractor, '_new_local_temppath', $this->base, 'pre', 'tar'));
	}

	public function testCliOutputThatCannotBeOpenedIsRemoved()
	{
		if (PHP_OS_FAMILY === 'Windows') {
			$this->markTestSkipped('Windows ignores the umask that makes the output unreadable.');
		}
		$this->skipWhenRoot();
		$extractor = new TTarPlatformTestExtractor(__DIR__ . '/data/test_xz.tar.xz');
		$umask = umask(0o777);
		try {
			$extractor->extract($this->base . '/dest');
			$this->fail('A decompressed tar without read permission was opened.');
		} catch (\Exception $e) {
			$this->assertStringStartsWith('Unable to open the CLI-decompressed archive', $e->getMessage());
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

	/** @var ?bool Whether the PHP decompression extensions are loaded; null uses the real state. */
	public static ?bool $extensions = null;

	protected function _hasDecompressExtension(int $compression): bool
	{
		return self::$extensions ?? parent::_hasDecompressExtension($compression);
	}

	protected function _local_temp_directory(?string $p_tempDir = null): string
	{
		return self::$tempDir ?? parent::_local_temp_directory($p_tempDir);
	}

	protected static function isSystemWindows(): bool
	{
		return self::$windows ?? parent::isSystemWindows();
	}
}
