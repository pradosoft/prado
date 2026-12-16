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
		if (PHP_OS_FAMILY === 'Windows') {
			$this->markTestSkipped('The failure paths need symbolic links, POSIX permissions, and / separators in messages.');
		}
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

	/**
	 * Writes the archive and returns an extractor of it.
	 * @param string[] $entries The entries from {@see TarTestHelper}.
	 */
	private function extractor(array $entries, bool $atomic = false): TTarFileExtractor
	{
		TarTestHelper::writeTar($this->tarFile, $entries);
		$extractor = new TTarFileExtractor($this->tarFile);
		$extractor->setAtomic($atomic);
		return $extractor;
	}

	/**
	 * Extracts and returns the message of the exception it throws.
	 */
	private function extractError(TTarFileExtractor $extractor, ?string $dest = null): string
	{
		try {
			$extractor->extract($dest ?? $this->dest);
		} catch (\Exception $e) {
			return $e->getMessage();
		}
		$this->fail('The extraction succeeded.');
	}

	public static function modeProvider(): array
	{
		return ['direct' => [false], 'atomic' => [true]];
	}

	public function testEmptyLongLinkIsALinkWithoutATarget()
	{
		$extractor = $this->extractor([
			TarTestHelper::header('././@LongLink', 0, 'K', '', 0, 0, 0, 0, '', ''),
			TarTestHelper::entry('lnk', '', '2', 'a.txt'),
			TarTestHelper::entry('a.txt', 'A'),
		]);
		$this->assertSame('', $extractor->getManifestValue('lnk', 'tarlink_norm'));
		$this->assertSame('Symlink target outside extraction directory: ', $this->extractError($extractor));
		$extractor->setStrict(false);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame(['a.txt'], $this->listDir($this->dest));
		$this->assertSame(TTarFileExtractor::REASON_SYMLINK, $extractor->getExtractManifestInfo('lnk')['reason']);
	}

	public function testLongNamesOfWholeBlocks()
	{
		$name = str_repeat('d', 300) . '/' . str_repeat('n', 210);
		$link = str_repeat('t', 600);
		[$nameHeader, $nameEntry] = TarTestHelper::gnuLongNamePair(substr($name, 0, 511), '', '5');
		[$linkHeader, $linkEntry] = TarTestHelper::gnuLongLinkPair('lnk', $link);
		$extractor = $this->extractor([$nameHeader, $nameEntry, $linkHeader, $linkEntry]);
		$this->assertSame([substr($name, 0, 511) . '/', 'lnk'], array_keys($extractor->getManifest()));
		$this->assertSame($link, $extractor->getManifestValue('lnk', 'tarlink'));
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

	public function testTruncatedHeaderIsRefused()
	{
		file_put_contents($this->tarFile, TarTestHelper::entry('a.txt', 'A') . str_repeat('x', 88));
		$this->assertSame('Invalid block size : 88', $this->extractError(new TTarFileExtractor($this->tarFile)));
	}

	public static function truncatedDataProvider(): array
	{
		return ['at a block' => [1024, 512], 'inside a block' => [1212, 700]];
	}

	/**
	 * @dataProvider truncatedDataProvider
	 */
	public function testTruncatedFileDataIsRefused(int $length, int $written)
	{
		file_put_contents($this->tarFile, substr(TarTestHelper::entry('big.txt', str_repeat('x', 1500)), 0, $length));
		foreach ([false, true] as $atomic) {
			$extractor = new TTarFileExtractor($this->tarFile);
			$extractor->setAtomic($atomic);
			$this->assertMatchesRegularExpression(
				'/^Extracted file .*big\.txt has incorrect size ' . $written . ' \(1500 expected\)\. Archive may be corrupted\.$/',
				$this->extractError($extractor)
			);
			$this->assertSame([], $this->listDir($this->dest));
		}
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testExtractToADirectoryNamedZero(bool $atomic)
	{
		mkdir($this->dest . '/0');
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')], $atomic);
		$cwd = getcwd();
		chdir($this->dest);
		try {
			$this->assertTrue($extractor->extract('0'));
		} finally {
			chdir($cwd);
		}
		$this->assertSame(['a.txt'], $this->listDir($this->dest . '/0'));
		$this->assertSame('0' . DIRECTORY_SEPARATOR . 'a.txt', $extractor->getExtractManifestInfo('a.txt')['extractedPath']);
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testRepeatedSymlinkReplacesADanglingOne(bool $atomic)
	{
		$extractor = $this->extractor([
			TarTestHelper::entry('b.txt', 'B'),
			TarTestHelper::entry('lnk', '', '2', 'missing'),
			TarTestHelper::entry('lnk', '', '2', 'b.txt'),
		], $atomic);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('b.txt', readlink($this->dest . '/lnk'));
		$this->assertSame(['b.txt', 'lnk'], $this->listDir($this->dest));
	}

	public function testSymlinkOverADanglingSymlinkFollowsTheConflictMode()
	{
		symlink('missing', $this->dest . '/lnk');
		$extractor = $this->extractor([TarTestHelper::entry('b.txt', 'B'), TarTestHelper::entry('lnk', '', '2', 'b.txt')]);
		$extractor->setConflictMode(TTarFileExtractor::CONFLICT_SKIP);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('missing', readlink($this->dest . '/lnk'));
		$this->assertSame(TTarFileExtractor::REASON_CONFLICT_SKIP, $extractor->getExtractManifestInfo('lnk')['reason']);
		$this->assertSame(['b.txt', 'lnk'], $this->listDir($this->dest));
	}

	public function testFailedExtractionRestoresADanglingSymlink()
	{
		symlink('missing', $this->dest . '/lnk');
		$extractor = $this->extractor([TarTestHelper::entry('lnk', 'file'), TarTestHelper::entry('dir', '', '5'), TarTestHelper::entry('hard', '', '1', 'dir')]);
		$this->assertSame("Unable to create hard link: {$this->dest}/hard", $this->extractError($extractor));
		$this->assertSame('missing', readlink($this->dest . '/lnk'));
	}

	public function testSkippedDanglingSymlinkIsRemovedFromStaging()
	{
		file_put_contents($this->dest . '/lnk', 'OLD');
		$extractor = $this->extractor([TarTestHelper::entry('lnk', '', '2', 'missing')], true);
		$extractor->setConflictMode(TTarFileExtractor::CONFLICT_SKIP);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('OLD', file_get_contents($this->dest . '/lnk'));
		$this->assertSame(['lnk'], $this->listDir($this->dest));
	}

	public function testRepeatedEntryRollsBackToTheOriginal()
	{
		file_put_contents($this->dest . '/a.txt', 'ORIGINAL');
		symlink('a.txt', $this->dest . '/lnk');
		TarTestHelper::writeTar($this->tarFile, [
			TarTestHelper::entry('a.txt', 'FIRST'),
			TarTestHelper::entry('lnk', 'FIRST'),
			TarTestHelper::entry('new.txt', 'FIRST'),
			TarTestHelper::entry('a.txt', 'SECOND'),
			TarTestHelper::entry('lnk', '', '2', 'new.txt'),
			TarTestHelper::entry('new.txt', 'SECOND'),
		]);
		file_put_contents($this->tarFile, substr(file_get_contents($this->tarFile), 0, -1024) . substr(TarTestHelper::entry('big.txt', str_repeat('x', 1500)), 0, 1024));
		$this->assertStringContainsString('has incorrect size', $this->extractError(new TTarFileExtractor($this->tarFile)));
		$this->assertSame('ORIGINAL', file_get_contents($this->dest . '/a.txt'));
		$this->assertSame('a.txt', readlink($this->dest . '/lnk'));
		$this->assertSame(['a.txt', 'lnk'], $this->listDir($this->dest));
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testFileThatReplacesADirectoryLeavesNoBackup(bool $atomic)
	{
		mkdir($this->dest . '/sub');
		file_put_contents($this->dest . '/sub/old.txt', 'OLD');
		$extractor = $this->extractor([TarTestHelper::entry('sub', 'now a file')], $atomic);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('now a file', file_get_contents($this->dest . '/sub'));
		$this->assertSame(['sub'], $this->listDir($this->dest));
	}

	public function testCorruptHeaderIsAnInvalidChecksum()
	{
		file_put_contents($this->tarFile, str_repeat('x', 1024));
		$extractor = new TTarFileExtractor($this->tarFile);
		foreach (['getManifest', 'extract'] as $method) {
			try {
				$method === 'extract' ? $extractor->extract($this->dest) : $extractor->getManifest();
				$this->fail("{$method}() read a corrupt header.");
			} catch (\Exception $e) {
				$this->assertSame(\Exception::class, get_class($e));
				$this->assertStringStartsWith('Invalid checksum for file "xxx', $e->getMessage());
			}
		}
	}
}
