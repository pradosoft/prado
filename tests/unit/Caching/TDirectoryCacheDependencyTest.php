<?php

namespace Prado\Test\Unit\Caching;

use Prado\Caching\TDirectoryCacheDependency;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TIOException;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class TDirectoryCacheDependencyTest extends \PHPUnit\Framework\TestCase
{
	use TTempDirectoryTrait;

	protected function setUp(): void
	{
	}

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	public function testDirectoryName()
	{
		$directory = realpath(__DIR__ . '/temp');
		$dependency = new TDirectoryCacheDependency(__DIR__ . '/temp');
		$this->assertEquals($dependency->getDirectory(), $directory);

		try {
			$dependency = new TDirectoryCacheDependency(__DIR__ . '/temp2');
			$this->fail("Expected exception is not raised");
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testRecursiveCheck()
	{
		$directory = realpath(__DIR__ . '/temp');
		$dependency = new TDirectoryCacheDependency(__DIR__ . '/temp');
		$this->assertTrue($dependency->getRecursiveCheck());
		$dependency->setRecursiveCheck(false);
		$this->assertFalse($dependency->getRecursiveCheck());
	}

	public function testRecursiveLevel()
	{
		$directory = realpath(__DIR__ . '/temp');
		$dependency = new TDirectoryCacheDependency(__DIR__ . '/temp');
		$this->assertEquals($dependency->getRecursiveLevel(), -1);
		$dependency->setRecursiveLevel(5);
		$this->assertEquals($dependency->getRecursiveLevel(), 5);
	}

	public function testHasChanged()
	{
		$tempFile = __DIR__ . '/temp/foo.txt';
		@unlink($tempFile);
		$fw = fopen($tempFile, "w");
		fwrite($fw, "test");
		fclose($fw);
		clearstatcache();

		$dependency = new TDirectoryCacheDependency(dirname($tempFile));
		$str = serialize($dependency);

		// test directory not changed
		sleep(2);
		$dependency = unserialize($str);
		$this->assertFalse($dependency->getHasChanged());

		// change file
		$fw = fopen($tempFile, "w");
		fwrite($fw, "test again");
		fclose($fw);
		clearstatcache();

		// test file changed
		sleep(2);
		$dependency = unserialize($str);
		$this->assertTrue($dependency->getHasChanged());

		@unlink($tempFile);
	}

	public function testGetHasChangedTrueWhenDirectoryRemoved()
	{
		$dir = $this->makeTempDirectory('prado_dirdep_');
		$dependency = new TDirectoryCacheDependency($dir);
		$this->assertFalse($dependency->getHasChanged());

		rmdir($dir);

		$this->assertTrue($dependency->getHasChanged());
	}

	public function testGetHasChangedThrowsWhenDirectoryCannotBeOpened()
	{
		if (!function_exists('posix_getuid') || posix_getuid() === 0) {
			$this->markTestSkipped('Test requires a non-root POSIX environment.');
		}
		$dir = $this->makeTempDirectory('prado_dirdep_');
		$dependency = new TDirectoryCacheDependency($dir);

		chmod($dir, 0o000);
		try {
			$this->expectException(TIOException::class);
			$dependency->getHasChanged();
		} finally {
			chmod($dir, 0o777);
		}
	}

	public function testGetHasChangedSeesMtimeChangedByAnotherProcess()
	{
		// With one file, the last path one scan reads is the first path the next scan
		// reads, so the stat cache of this process still holds it.
		$dir = $this->makeTempDirectory('prado_dirdep_');
		$file = $dir . '/only.txt';
		file_put_contents($file, 'test');
		$dependency = new TDirectoryCacheDependency($dir);
		$this->assertFalse($dependency->getHasChanged());

		$this->touchInChildProcess($file, filemtime($file) - 3600);

		$this->assertTrue($dependency->getHasChanged());
	}

	/**
	 * Sets a file's modification time from a child PHP process. PHP's own `touch()`
	 * clears the stat cache of the calling process, which hides a stale read.
	 */
	private function touchInChildProcess(string $file, int $mtime): void
	{
		$command = [PHP_BINARY, '-n', '-r', 'exit(touch($argv[1], (int) $argv[2]) ? 0 : 1);', $file, (string) $mtime];
		$process = proc_open($command, [], $pipes);
		$this->assertSame(0, proc_close($process), 'The child process must set the modification time.');
	}

}
