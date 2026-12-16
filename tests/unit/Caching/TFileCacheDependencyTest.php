<?php

namespace Prado\Test\Unit\Caching;

use Prado\Caching\TFileCacheDependency;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;

class TFileCacheDependencyTest extends \PHPUnit\Framework\TestCase
{
	use TTempDirectoryTrait;

	protected function setUp(): void
	{
	}

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	public function testFileName()
	{
		$dependency = new TFileCacheDependency(__FILE__);
		$this->assertEquals($dependency->getFileName(), __FILE__);
		$this->assertEquals($dependency->getTimestamp(), filemtime(__FILE__));

		$dependency = new TFileCacheDependency(__DIR__ . '/foo.txt');
		$this->assertFalse($dependency->getTimestamp());
	}

	public function testHasChanged()
	{
		$tempFile = __DIR__ . '/temp/foo.txt';
		@unlink($tempFile);
		$fw = fopen($tempFile, "w");
		fwrite($fw, "test");
		fclose($fw);
		clearstatcache();

		$dependency = new TFileCacheDependency($tempFile);
		$str = serialize($dependency);

		// test file not changed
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

	public function testGetHasChangedSeesMtimeChangedByAnotherProcess()
	{
		$file = $this->makeTempDirectory('prado_filedep_') . '/tracked.txt';
		file_put_contents($file, 'test');
		$dependency = new TFileCacheDependency($file);
		// This read leaves the file in the stat cache of this process.
		$this->assertFalse($dependency->getHasChanged());

		$this->touchInChildProcess($file, $dependency->getTimestamp() - 3600);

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
