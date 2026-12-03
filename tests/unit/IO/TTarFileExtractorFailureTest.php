<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\Harness\IO\TarTestHelper;

/**
 * Unit tests for the failure paths of {@see \Prado\IO\TTarFileExtractor}: an archive
 * that cannot be opened or read, a destination that cannot be written, and the
 * cleanup and rollback that follow.
 */
class TTarFileExtractorFailureTest extends TestCase
{
	private string $base = '';
	private string $dest = '';
	private string $tarFile = '';

	protected function setUp(): void
	{
		$this->base = sys_get_temp_dir() . '/prado_tar_failure_' . uniqid();
		$this->dest = $this->base . '/dest';
		mkdir($this->dest, 0o777, true);
		$this->tarFile = $this->base . '/archive.tar';
	}

	protected function tearDown(): void
	{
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
	 * Lists the entries of a directory.
	 * @return string[] The names.
	 */
	private function listDir(string $dir): array
	{
		return array_values(array_diff(scandir($dir), ['.', '..']));
	}

	public function testAtomicExtractionOfAnUnopenableArchiveRemovesItsStaging()
	{
		$extractor = new TTarFileExtractor($this->base . '/missing.tar');
		$extractor->setAtomic(true);
		try {
			$extractor->extract($this->dest);
			$this->fail('A missing archive was extracted.');
		} catch (\Exception $e) {
			$this->assertStringStartsWith('Unable to open in read binary mode', $e->getMessage());
		}
		$this->assertSame([], $this->listDir($this->dest), 'The staging directory is removed.');
	}
}
