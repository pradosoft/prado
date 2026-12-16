<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\Harness\IO\TarTestHelper;

/**
 * Symbolic links on disk, created by the archive or already present, cannot lead an
 * entry, a link target, or a hard link out of the destination.
 */
class TTarFileExtractorSymlinkChainTest extends TestCase
{
	private string $base = '';
	private string $dest = '';
	private string $outside = '';
	private string $tarFile = '';

	protected function setUp(): void
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('Symlink creation requires elevated privileges on Windows.');
		}
		$this->base = sys_get_temp_dir() . '/prado_tar_chain_' . uniqid();
		$this->dest = $this->base . '/dest';
		$this->outside = $this->base . '/outside';
		mkdir($this->dest, 0777, true);
		mkdir($this->outside, 0777, true);
		file_put_contents($this->outside . '/secret.txt', 'SECRET');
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
		@chmod($dir, 0777);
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

	private function writeTar(array $entries): TTarFileExtractor
	{
		TarTestHelper::writeTar($this->tarFile, $entries);
		return new TTarFileExtractor($this->tarFile);
	}

	/** The `lnk -> .`, `lnk/up -> ..` chain: each link is lexically inside the destination. */
	private function chain(): array
	{
		return [
			TarTestHelper::entry('lnk', '', '2', '.'),
			TarTestHelper::entry('lnk/up', '', '2', '..'),
		];
	}

	private function outsideListing(): array
	{
		$list = array_values(array_diff(scandir($this->base), ['.', '..', 'dest', 'outside', 'archive.tar']));
		return array_merge($list, array_values(array_diff(scandir($this->outside), ['.', '..', 'secret.txt'])));
	}

	private function destListing(): array
	{
		return array_values(array_diff(scandir($this->dest), ['.', '..']));
	}

	public function testChainedSymlinkCannotWriteOutsideDestination(): void
	{
		$extractor = $this->writeTar([...$this->chain(), TarTestHelper::entry('up/outside/PWNED.txt', 'pwned')]);
		try {
			$extractor->extract($this->dest);
			$this->fail('Extraction through a chained symlink must be refused.');
		} catch (\Exception $e) {
			$this->assertStringContainsString('outside extraction directory', $e->getMessage());
		}
		$this->assertSame([], $this->outsideListing());
		$this->assertSame('SECRET', file_get_contents($this->outside . '/secret.txt'));
		$this->assertSame([], $this->destListing(), 'The failed extraction is rolled back.');
	}

	public function testChainedSymlinkCannotReplaceAFileOutsideDestination(): void
	{
		$extractor = $this->writeTar([...$this->chain(), TarTestHelper::entry('up/outside/secret.txt', 'REPLACED')]);
		try {
			$extractor->extract($this->dest);
			$this->fail('Extraction through a chained symlink must be refused.');
		} catch (\Exception) {
		}
		$this->assertSame('SECRET', file_get_contents($this->outside . '/secret.txt'));
	}

	public function testChainedSymlinkCannotHardLinkAFileOutsideDestination(): void
	{
		$extractor = $this->writeTar([
			TarTestHelper::entry('lnk', '', '2', '.'),
			TarTestHelper::entry('stolen', '', '1', 'lnk/../outside/secret.txt'),
		]);
		$extractor->setStrict(false);
		$extractor->extract($this->dest);
		$this->assertFileDoesNotExist($this->dest . '/stolen');
		$skipped = $extractor->getSkippedFiles();
		$this->assertSame(TTarFileExtractor::SECURITY_LINKPATH_OUTSIDE_DESTINATION, $skipped['stolen']['security'] ?? null);
	}

	public function testNonStrictSkipsEntriesThroughAnEscapingSymlink(): void
	{
		$extractor = $this->writeTar([...$this->chain(), TarTestHelper::entry('up/outside/PWNED.txt', 'pwned')]);
		$extractor->setStrict(false);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame([], $this->outsideListing());
		$this->assertTrue(is_link($this->dest . '/lnk'));
		$this->assertFalse(is_link($this->dest . '/up'), 'The escaping link is not created.');
		$skipped = $extractor->getSkippedFiles();
		$this->assertSame(TTarFileExtractor::SECURITY_LINKPATH_OUTSIDE_DESTINATION, $skipped['lnk/up']['security'] ?? null);
		$this->assertSame('pwned', file_get_contents($this->dest . '/up/outside/PWNED.txt'), 'Without the link the entry lands inside.');
	}

	public function testSymlinkMadeEscapingByALaterEntryIsRefused(): void
	{
		// 'a -> b/..' resolves inside while 'b' does not exist; 'b -> .' then makes it the parent.
		$entries = [
			TarTestHelper::entry('a', '', '2', 'b/..'),
			TarTestHelper::entry('b', '', '2', '.'),
		];
		$extractor = $this->writeTar($entries);
		try {
			$extractor->extract($this->dest);
			$this->fail('A symlink that resolves outside after extraction must be refused.');
		} catch (\Exception $e) {
			$this->assertStringContainsString('Symlink target outside extraction directory', $e->getMessage());
		}
		$this->assertSame([], $this->destListing());

		$extractor = $this->writeTar($entries);
		$extractor->setStrict(false);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertFalse(is_link($this->dest . '/a'));
		$this->assertTrue(is_link($this->dest . '/b'));
		$this->assertSame(TTarFileExtractor::REASON_SYMLINK, $extractor->getSkippedFiles()['a']['reason'] ?? null);
	}

	public function testAtomicChainLeavesDestinationUnchanged(): void
	{
		file_put_contents($this->dest . '/keep.txt', 'keep');
		touch($this->dest, 1000000000);
		clearstatcache();
		$mode = fileperms($this->dest) & 0o7777;
		$extractor = $this->writeTar([...$this->chain(), TarTestHelper::entry('up/outside/PWNED.txt', 'pwned')]);
		$extractor->setAtomic(true);
		try {
			$extractor->extract($this->dest);
			$this->fail('Extraction through a chained symlink must be refused.');
		} catch (\Exception) {
		}
		clearstatcache();
		$this->assertSame(['keep.txt'], $this->destListing());
		$this->assertSame($mode, fileperms($this->dest) & 0o7777);
		$this->assertSame([], $this->outsideListing());
	}

	public function testExistingSymlinkOutOfDestinationIsNotFollowed(): void
	{
		symlink($this->outside, $this->dest . '/ext');
		$extractor = $this->writeTar([TarTestHelper::entry('ext/PWNED.txt', 'pwned')]);
		try {
			$extractor->extract($this->dest);
			$this->fail('Writing through a symlink to outside the destination must be refused.');
		} catch (\Exception $e) {
			$this->assertStringContainsString('through a symbolic link', $e->getMessage());
		}
		$this->assertFileDoesNotExist($this->outside . '/PWNED.txt');

		$extractor = $this->writeTar([TarTestHelper::entry('ext/PWNED.txt', 'pwned')]);
		$extractor->setStrict(false);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertFileDoesNotExist($this->outside . '/PWNED.txt');
		$this->assertSame(TTarFileExtractor::SECURITY_ZIP_SLIP_ATTACK, $extractor->getSkippedFiles()['ext/PWNED.txt']['security'] ?? null);
	}

	public function testAtomicMergeDoesNotFollowAnExistingSymlinkOutOfDestination(): void
	{
		symlink($this->outside, $this->dest . '/ext');
		$extractor = $this->writeTar([TarTestHelper::entry('ext/PWNED.txt', 'pwned')]);
		$extractor->setAtomic(true);
		try {
			$extractor->extract($this->dest);
			$this->fail('Merging through a symlink to outside the destination must be refused.');
		} catch (\Exception $e) {
			$this->assertStringContainsString('through a symbolic link', $e->getMessage());
		}
		$this->assertFileDoesNotExist($this->outside . '/PWNED.txt');
		$this->assertSame(['ext'], $this->destListing());
	}

	public function testDirectorySymlinkInsideDestinationIsFollowed(): void
	{
		$extractor = $this->writeTar([
			TarTestHelper::entry('real/', '', '5'),
			TarTestHelper::entry('alias', '', '2', 'real'),
			TarTestHelper::entry('alias/file.txt', 'content'),
		]);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('content', file_get_contents($this->dest . '/real/file.txt'));
	}

	public function testRegularFileReplacesASymlinkAtItsPath(): void
	{
		$extractor = $this->writeTar([
			TarTestHelper::entry('target.txt', 'target'),
			TarTestHelper::entry('f', '', '2', 'target.txt'),
			TarTestHelper::entry('f', 'replacement'),
		]);
		$extractor->setAtomic(true);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertFalse(is_link($this->dest . '/f'));
		$this->assertSame('replacement', file_get_contents($this->dest . '/f'));
		$this->assertSame('target', file_get_contents($this->dest . '/target.txt'));
	}

	public function testSymlinkLoopIsRefused(): void
	{
		$extractor = $this->writeTar([
			TarTestHelper::entry('x', '', '2', 'y'),
			TarTestHelper::entry('y', '', '2', 'x'),
		]);
		$extractor->setStrict(false);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame(TTarFileExtractor::REASON_SYMLINK, $extractor->getSkippedFiles()['x']['reason'] ?? null);
	}

	/**
	 * A hard link names another archive member, relative to the archive root, as tar
	 * defines it; a symlink target is relative to the link's directory.
	 */
	public function testHardLinkNameIsRelativeToTheArchiveRoot(): void
	{
		$entries = [
			TarTestHelper::entry('dir/', '', '5'),
			TarTestHelper::entry('dir/a', 'hello'),
			TarTestHelper::entry('dir/b', '', '1', 'dir/a'),
		];
		foreach ([false, true] as $atomic) {
			$extractor = $this->writeTar($entries);
			$extractor->setAtomic($atomic);
			$this->assertTrue($extractor->extract($this->dest));
			$this->assertSame('hello', file_get_contents($this->dest . '/dir/b'));
			$this->assertSame(fileinode($this->dest . '/dir/a'), fileinode($this->dest . '/dir/b'));
			$this->removeDirectory($this->dest);
			mkdir($this->dest);
		}
	}
}
