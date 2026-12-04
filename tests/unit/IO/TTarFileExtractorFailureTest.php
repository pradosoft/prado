<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\Harness\IO\TarTestHelper;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for the failure paths of {@see \Prado\IO\TTarFileExtractor}: an archive
 * that cannot be opened or read, a destination that cannot be written, and the
 * cleanup and rollback that follow.
 *
 * {@see TTarFailureTestExtractor} injects the faults that the filesystem cannot
 * produce on demand.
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
		TTarFailureTestExtractor::reset();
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

	private function skipWhenRoot(): void
	{
		if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
			$this->markTestSkipped('The superuser writes into a directory without permissions.');
		}
	}

	/**
	 * Writes the archive and returns an extractor of it.
	 * @param string[] $entries The entries from {@see TarTestHelper}.
	 */
	private function extractor(array $entries, bool $atomic = false): TTarFailureTestExtractor
	{
		TarTestHelper::writeTar($this->tarFile, $entries);
		$extractor = new TTarFailureTestExtractor($this->tarFile);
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

	public static function conflictCallableProvider(): array
	{
		return [
			'false without a reason' => [false, null, TTarFileExtractor::REASON_CONFLICT_CALLABLE_SKIP],
			'false with a reason' => [false, 'mine', 'mine'],
			'type error' => ['error', null, TTarFileExtractor::REASON_CONFLICT_CALLABLE_ERROR_SKIP],
			'true' => [true, null, null],
		];
	}

	/**
	 * @dataProvider conflictCallableProvider
	 */
	public function testConflictCallableDecidesAnExistingFile(bool|string $result, ?string $setReason, ?string $reason)
	{
		foreach ([false, true] as $atomic) {
			file_put_contents($this->dest . '/a.txt', 'OLD');
			$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'NEW')], $atomic);
			$extractor->setConflictMode(function (array $entry, string $path, ?string &$why) use ($result, $setReason): bool {
				if ($result === 'error') {
					return (fn (int $value): bool => true)('not an int');
				}
				$why = $setReason;
				return $result;
			});
			$this->assertTrue($extractor->extract($this->dest));
			$this->assertSame($result === true ? 'NEW' : 'OLD', file_get_contents($this->dest . '/a.txt'));
			$this->assertSame($reason, $extractor->getExtractManifestInfo('a.txt')['reason'] ?? null);
			$this->assertSame(['a.txt'], $this->listDir($this->dest));
		}
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testLongHeaderHookStopsTheExtraction(bool $atomic)
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A'), TarTestHelper::entry('stop', 'B')], $atomic);
		TTarFailureTestExtractor::$stopAt = 'stop';
		$this->assertFalse($extractor->extract($this->dest));
		$this->assertSame([], $this->listDir($this->dest), 'The entries written before the stop are removed.');
	}

	public function testSpecialFileDataIsSkipped()
	{
		$entries = [
			TarTestHelper::entry('dev', str_repeat('d', 600), '3'),
			TarTestHelper::entry('fifo', 'f', '6'),
			TarTestHelper::entry('b.txt', 'B'),
		];
		$extractor = $this->extractor($entries);
		$this->assertSame(['b.txt', 'dev', 'fifo'], array_keys($extractor->getManifest()));
		$this->assertSame(TTarFileExtractor::REASON_DEVICE, $extractor->getManifestValue('dev', 'reason'));

		foreach ([false, true] as $atomic) {
			$extractor = $this->extractor($entries, $atomic);
			$extractor->setStrict(false);
			$this->assertTrue($extractor->extract($this->dest));
			$this->assertSame('B', file_get_contents($this->dest . '/b.txt'));
			$this->assertSame(['b.txt'], $this->listDir($this->dest));
			$this->assertSame(TTarFileExtractor::REASON_DEVICE, $extractor->getExtractManifestInfo('dev')['reason']);
			unlink($this->dest . '/b.txt');
		}
	}

	public function testUnsafeEntryDataIsSkippedInTheManifest()
	{
		$extractor = $this->extractor([TarTestHelper::entry('../evil', str_repeat('e', 600)), TarTestHelper::entry('b.txt', 'B')]);
		$this->assertSame(TTarFileExtractor::REASON_ZIP_SLIP, $extractor->getManifestValue('../evil', 'reason'));
		$this->assertSame(1, $extractor->getManifestValue('b.txt', 'size'));
	}

	public function testDirCheckOverrideThatFailsStopsTheExtraction()
	{
		TTarFailureTestExtractor::$dirCheckFails = $this->dest . '/sub';
		$extractor = $this->extractor([TarTestHelper::entry('sub/deeper/a.txt', 'A')]);
		$this->assertSame("Unable to create path for '{$this->dest}/sub/deeper/a.txt'", $this->extractError($extractor));
		$this->assertSame([], $this->listDir($this->dest));
	}

	public function testDirectoryThatCannotBeCreatedStopsTheExtraction()
	{
		$this->skipWhenRoot();
		mkdir($this->dest . '/ro');
		chmod($this->dest . '/ro', 0o555);
		$extractor = $this->extractor([TarTestHelper::entry('ro/sub', '', '5')]);
		$this->assertSame("Unable to create directory {$this->dest}/ro/sub", $this->extractError($extractor));

		$extractor = $this->extractor([TarTestHelper::entry('ro/sub/a.txt', 'A')]);
		$this->assertSame("Unable to create directory '{$this->dest}/ro/sub'", $this->extractError($extractor));
	}

	public function testDuplicateSymlinkReplacesTheFirst()
	{
		foreach ([false, true] as $atomic) {
			$extractor = $this->extractor([
				TarTestHelper::entry('a.txt', 'A'),
				TarTestHelper::entry('b.txt', 'B'),
				TarTestHelper::entry('lnk', '', '2', 'a.txt'),
				TarTestHelper::entry('lnk', '', '2', 'b.txt'),
			], $atomic);
			$this->assertTrue($extractor->extract($this->dest));
			$this->assertSame('b.txt', readlink($this->dest . '/lnk'));
			$this->assertSame(['a.txt', 'b.txt', 'lnk'], $this->listDir($this->dest));
			array_map('unlink', [$this->dest . '/a.txt', $this->dest . '/b.txt', $this->dest . '/lnk']);
		}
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

	public function testHardLinkToADirectoryStopsTheExtraction()
	{
		$extractor = $this->extractor([TarTestHelper::entry('dir', '', '5'), TarTestHelper::entry('hard', '', '1', 'dir')]);
		$this->assertSame("Unable to create hard link: {$this->dest}/hard", $this->extractError($extractor));
	}

	public function testFileOverADirectoryEntryStopsTheAtomicExtraction()
	{
		$extractor = $this->extractor([TarTestHelper::entry('sub', '', '5'), TarTestHelper::entry('sub', 'file')], true);
		$this->assertMatchesRegularExpression('/^Error while opening .*\/sub in write binary mode$/', $this->extractError($extractor));
		$this->assertSame([], $this->listDir($this->dest));
	}

	public function testBackupDirectoryThatCannotBeCreatedRestoresTheDestination()
	{
		file_put_contents($this->dest . '/blocker', 'not a directory');
		file_put_contents($this->dest . '/a.txt', 'OLD');
		TTarFailureTestExtractor::$backupDirName = 'blocker/backup';
		$extractor = $this->extractor([TarTestHelper::entry('new.txt', 'N'), TarTestHelper::entry('a.txt', 'NEW')]);
		$this->assertSame("Unable to create restore backup directory '{$this->dest}/blocker/backup'", $this->extractError($extractor));
		$this->assertSame('OLD', file_get_contents($this->dest . '/a.txt'));
		$this->assertSame(['a.txt', 'blocker'], $this->listDir($this->dest));
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testFileThatCannotBeBackedUpRestoresTheDestination(bool $atomic)
	{
		$this->skipWhenRoot();
		file_put_contents($this->dest . '/a.txt', 'OLD');
		mkdir($this->dest . '/ro');
		file_put_contents($this->dest . '/ro/b.txt', 'OLD');
		chmod($this->dest . '/ro', 0o555);
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'NEW'), TarTestHelper::entry('ro/b.txt', 'NEW')], $atomic);
		$message = $atomic ? "Unable to backup '{$this->dest}/ro/b.txt' for atomic replace" : "Unable to backup '{$this->dest}/ro/b.txt' before overwrite";
		$this->assertSame($message, $this->extractError($extractor));
		$this->assertSame('OLD', file_get_contents($this->dest . '/a.txt'));
		$this->assertSame('OLD', file_get_contents($this->dest . '/ro/b.txt'));
		$this->assertSame(['a.txt', 'ro'], $this->listDir($this->dest));
	}

	public function testStagingDirectoryThatCannotBeCreatedStopsTheExtraction()
	{
		file_put_contents($this->base . '/blocker', 'not a directory');
		TTarFailureTestExtractor::$stagingParent = $this->base . '/blocker';
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')], true);
		$this->assertStringStartsWith("Unable to create atomic staging directory '{$this->base}/blocker/", $this->extractError($extractor));
		$this->assertSame([], $this->listDir($this->dest));
	}

	public function testStagedFileThatCannotBeMovedRestoresTheDestination()
	{
		file_put_contents($this->dest . '/a.txt', 'OLD');
		TTarFailureTestExtractor::$onStagingReady = function (string $stagingDir): void {
			unlink($stagingDir . '/b.txt');
		};
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'NEW'), TarTestHelper::entry('b.txt', 'B')], true);
		$this->assertMatchesRegularExpression("/^Unable to move '.*\\/b\\.txt' to '.*\\/dest\\/b\\.txt'$/", $this->extractError($extractor));
		$this->assertSame('OLD', file_get_contents($this->dest . '/a.txt'));
		$this->assertSame(['a.txt'], $this->listDir($this->dest));
	}

	public function testMoveFileFallsBackToACopy()
	{
		$this->skipWhenRoot();
		$extractor = new TTarFileExtractor($this->tarFile);
		$from = $this->base . '/from';
		mkdir($from);
		file_put_contents($from . '/a.txt', 'A');
		symlink('a.txt', $from . '/lnk');
		chmod($from, 0o555);

		$this->assertTrue(PradoUnit::invoke($extractor, '_moveFile', $from . '/a.txt', $this->dest . '/a.txt'), 'A file is copied.');
		$this->assertSame('A', file_get_contents($this->dest . '/a.txt'));
		$this->assertTrue(PradoUnit::invoke($extractor, '_moveFile', $from . '/lnk', $this->dest . '/lnk'), 'A symbolic link is recreated.');
		$this->assertSame('a.txt', readlink($this->dest . '/lnk'));

		$this->assertFalse(PradoUnit::invoke($extractor, '_moveFile', $from . '/a.txt', $this->base . '/missing/a.txt'));
		$this->assertFalse(PradoUnit::invoke($extractor, '_moveFile', $from . '/lnk', $this->base . '/missing/lnk'));
	}

	public function testRemoveDirectoryLeavesAnUnreadableDirectory()
	{
		$this->skipWhenRoot();
		mkdir($this->base . '/locked');
		chmod($this->base . '/locked', 0o000);
		PradoUnit::invoke(new TTarFileExtractor($this->tarFile), '_removeDirectory', $this->base . '/locked');
		clearstatcache();
		$this->assertDirectoryExists($this->base . '/locked');
	}

	public function testConflictErrorScanSkipsEntriesThatWereNotStaged()
	{
		file_put_contents($this->dest . '/a.txt', 'OLD');
		$extractor = $this->extractor([
			TarTestHelper::entry('../up', '', '5'),
			TarTestHelper::entry('dev', '', '3'),
			TarTestHelper::entry('new.txt', 'N'),
		], true);
		$extractor->setStrict(false)->setConflictMode(TTarFileExtractor::CONFLICT_ERROR);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame(['a.txt', 'new.txt'], $this->listDir($this->dest));
	}

	public function testMergeRefusesADirectoryBehindASymbolicLink()
	{
		mkdir($this->base . '/outside');
		$extractor = $this->extractor([TarTestHelper::entry('out/sub', '', '5')], true);
		$extractor->setStrict(false);
		TTarFailureTestExtractor::$onStagingReady = function (): void {
			symlink($this->base . '/outside', $this->dest . '/out');
		};
		$this->assertSame(
			"Zip Slip path traversal attempt detected through a symbolic link: '{$this->dest}/out/sub'",
			$this->extractError($extractor)
		);
		$this->assertSame([], $this->listDir($this->base . '/outside'));
	}

	public function testExtractWithoutADestinationUsesTheWorkingDirectory()
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')]);
		$cwd = getcwd();
		chdir($this->dest);
		try {
			$this->assertTrue($extractor->extract());
		} finally {
			chdir($cwd);
		}
		$this->assertSame('A', file_get_contents($this->dest . '/a.txt'));
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testExtractCreatesAMissingDestination(bool $atomic)
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')], $atomic);
		$this->assertTrue($extractor->extract($this->dest . '/new'));
		$this->assertSame(['a.txt'], $this->listDir($this->dest . '/new'));
	}

	public function testEmptyArchiveHasAnEmptyManifest()
	{
		$extractor = $this->extractor([]);
		$this->assertSame([], $extractor->getManifest());
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame([], $extractor->getExtractManifest());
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

	public function testResolvePhysicalPathOfEdgePaths()
	{
		$extractor = new TTarFileExtractor($this->tarFile);
		$this->assertNull(PradoUnit::invoke($extractor, '_resolvePhysicalPath', ''), 'An empty path has no parent.');

		symlink($this->base . '/absent', $this->base . '/abs');
		symlink($this->base . '/loop', $this->base . '/loop');
		$this->assertSame(
			PradoUnit::invoke($extractor, '_resolvePhysicalPath', $this->base) . '/absent/x',
			PradoUnit::invoke($extractor, '_resolvePhysicalPath', $this->base . '/abs/x'),
			'A dangling link with an absolute target resolves through its target.'
		);
		$this->assertNull(PradoUnit::invoke($extractor, '_resolvePhysicalPath', $this->base . '/loop/x'), 'A link to itself is a loop.');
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

	public function testExtractModifyChecksTheDestinationParent()
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')]);
		$this->assertSame("Extraction destination parent '{$this->base}/missing' does not exist", $this->extractError($extractor, $this->base . '/missing/dest'));

		$this->skipWhenRoot();
		mkdir($this->base . '/ro');
		chmod($this->base . '/ro', 0o555);
		$this->assertSame("Extraction destination parent '{$this->base}/ro' is not writable", $this->extractError($extractor, $this->base . '/ro/dest'));
		chmod($this->dest, 0o555);
		$this->assertSame("Extraction destination '{$this->dest}' is not writable", $this->extractError($extractor));
	}

	public function testExtractModifyWithoutADestinationWritesNothing()
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')]);
		$cwd = getcwd();
		chdir($this->dest);
		try {
			$this->assertTrue(PradoUnit::invoke($extractor, 'extractModify', ''));
		} finally {
			chdir($cwd);
		}
		$this->assertSame([], $this->listDir($this->dest));
		$this->assertSame(['a.txt'], array_keys($extractor->getExtractManifest()));
	}

	/**
	 * @dataProvider modeProvider
	 */
	public function testExtractModifyRemovesAPathPrefix(bool $atomic)
	{
		$extractor = $this->extractor([
			TarTestHelper::entry('pre/', '', '5'),
			TarTestHelper::entry('pre/a.txt', 'A'),
			TarTestHelper::entry('pre/hard', '', '1', 'pre/a.txt'),
			TarTestHelper::entry('pre/lnk', '', '2', 'a.txt'),
			TarTestHelper::entry('other/b.txt', 'B'),
		], $atomic);
		$this->assertTrue(PradoUnit::invoke($extractor, 'extractModify', $this->dest, 'pre'));
		$this->assertSame(['a.txt', 'hard', 'lnk', 'other'], $this->listDir($this->dest));
		$this->assertSame('A', file_get_contents($this->dest . '/hard'));
		$this->assertSame('a.txt', readlink($this->dest . '/lnk'));
	}

	public function testExtractListOfSelectedEntries()
	{
		$extractor = $this->extractor([
			TarTestHelper::entry('a.txt', 'A'),
			TarTestHelper::entry('dir/b.txt', 'B'),
			TarTestHelper::entry('c.txt', 'C'),
		]);
		PradoUnit::invoke($extractor, '_openRead');
		$manifest = [];
		try {
			$this->assertTrue((new \ReflectionMethod($extractor, '_extractList'))->invokeArgs($extractor, [$this->dest, &$manifest, ['dir/', 'c.txt'], null]));
		} finally {
			PradoUnit::invoke($extractor, '_close');
		}
		$this->assertSame(['c.txt', 'dir'], $this->listDir($this->dest));
		$this->assertSame(['a.txt' => false, 'dir/b.txt' => true, 'c.txt' => true], array_map(fn ($e) => $e['extracted'] ?? false, $manifest));
	}

	public function testReadBlockOfAnUnopenedArchive()
	{
		$this->assertFalse(PradoUnit::invoke(new TTarFileExtractor($this->tarFile), '_readBlock'));
	}

	public function testUnreadableCompressedArchiveIsRefused()
	{
		$this->skipWhenRoot();
		foreach (['gz' => 'gzip', 'bz2' => 'bzip2'] as $ext => $name) {
			if (!function_exists($ext === 'gz' ? 'gzopen' : 'bzopen')) {
				continue;
			}
			$path = $this->base . '/archive.tar.' . $ext;
			file_put_contents($path, 'x');
			chmod($path, 0o000);
			$this->assertSame("Unable to open {$name} in read binary mode '{$path}'", $this->extractError(new TTarFileExtractor($path)));
		}
	}

	public function testClearTempFileOfAMissingFile()
	{
		$extractor = new TTarFileExtractor($this->tarFile);
		PradoUnit::invoke($extractor, 'setTempPath', $this->base . '/missing.tar');
		$this->assertFalse($extractor->clearTempFile());
		$this->assertSame($this->base . '/missing.tar', $extractor->getTempPath());
	}

	public function testSetManifestOfANonArrayClearsIt()
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A')]);
		$this->assertSame(TTarFileExtractor::TYPE_FILE, $extractor->getManifestTypeFlag('a.txt'));
		PradoUnit::invoke($extractor, 'setManifest', 'not an array');
		$this->assertSame([], $extractor->getManifest());
		$this->assertNull($extractor->getManifestTypeFlag('a.txt'));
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

	public function testEmptyTypeflagIsARegularFile()
	{
		$extractor = $this->extractor([TarTestHelper::entry('a.txt', 'A', "\x00")]);
		$this->assertSame(TTarFileExtractor::TYPE_FILE, $extractor->getManifestTypeFlag('a.txt'));
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame('A', file_get_contents($this->dest . '/a.txt'));
	}

	public function testSymlinkWithoutATargetIsRefused()
	{
		$extractor = $this->extractor([TarTestHelper::entry('lnk', '', '2', '')]);
		$this->assertSame('Symlink target outside extraction directory: ', $this->extractError($extractor));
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

	public function testDriveLetterEntryIsUnsafe()
	{
		$extractor = $this->extractor([TarTestHelper::entry('C:/x.txt', 'X')]);
		$this->assertFalse($extractor->getManifestValue('C:/x.txt', 'filesafe'));
		$this->assertSame(TTarFileExtractor::REASON_ZIP_SLIP, $extractor->getManifestValue('C:/x.txt', 'reason'));
	}

	public function testPathHelpersOfEdgeInputs()
	{
		$extractor = new TTarFileExtractor($this->tarFile);
		$this->assertNull(PradoUnit::invoke($extractor, '_normalizePath', null));
		$this->assertSame('.', PradoUnit::invoke($extractor, '_normalizePath', 'a/..'));
		$this->assertSame('/', PradoUnit::invoke($extractor, '_normalizePath', '/a/..'));
		$this->assertFalse(PradoUnit::invoke($extractor, '_validatePathSecurity', '/a', '/../b'));
		$this->assertFalse(PradoUnit::invoke($extractor, '_validatePathSecurity', '/../a', '/b'));
		$this->assertFalse(PradoUnit::invoke($extractor, '_isPhysicallyInside', $this->dest, null));
		$this->assertFalse(PradoUnit::invoke($extractor, '_isRelativePathSafe', ''));
	}

	public static function manifestKeyProvider(): array
	{
		return [
			'file' => ['a.txt', 'a.txt'],
			'directory without a slash' => ['dir', 'dir/'],
			'file with a slash' => ['a.txt/', 'a.txt'],
			'directory with backslashes' => ['dir\\', 'dir/'],
			'missing' => ['b.txt', null],
			'missing with a slash' => ['b.txt/', null],
		];
	}

	/**
	 * @dataProvider manifestKeyProvider
	 */
	public function testManifestKeyVariants(string $path, ?string $key)
	{
		$entries = [TarTestHelper::entry('a.txt', 'A'), TarTestHelper::entry('dir', '', '5')];
		$extractor = $this->extractor($entries);
		$this->assertSame($key, $extractor->getManifestInfo($path)['tarpath_norm'] ?? null, 'The manifest is read on first use.');
		$this->assertSame($key, $extractor->getManifestInfo($path)['tarpath_norm'] ?? null, 'The manifest is reused.');
		$this->assertNull($extractor->getExtractManifestInfo($path), 'Nothing is extracted yet.');
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame($key, $extractor->getExtractManifestInfo($path)['tarpath_norm'] ?? null);
	}

	public static function closeProvider(): array
	{
		return [
			'tar, retained' => ['tar', false, true, true],
			'tar, cleared' => ['tar', false, false, false],
			'tar, forced' => ['tar', true, true, false],
			'gzip, retained' => ['gz', false, true, true],
			'gzip, cleared' => ['gz', false, false, false],
			'gzip, forced' => ['gz', true, true, false],
			'bzip2, retained' => ['bz2', false, true, true],
			'bzip2, cleared' => ['bz2', false, false, false],
			'bzip2, forced' => ['bz2', true, true, false],
			'closed, retained' => [null, false, true, true],
			'closed, cleared' => [null, false, false, false],
			'closed, forced' => [null, true, true, false],
		];
	}

	/**
	 * @dataProvider closeProvider
	 */
	public function testCloseClearsTheTempFile(?string $format, bool $force, bool $retain, bool $kept)
	{
		$entries = [TarTestHelper::entry('a.txt', 'A')];
		$path = $this->tarFile . ($format === null || $format === 'tar' ? '' : '.' . $format);
		match ($format) {
			'gz' => function_exists('gzopen') ? TarTestHelper::writeTarGz($path, $entries) : $this->markTestSkipped('zlib is not loaded.'),
			'bz2' => TarTestHelper::writeTarBz2($path, $entries, $this),
			default => TarTestHelper::writeTar($path, $entries),
		};
		$extractor = new TTarFileExtractor($path);
		if ($format !== null) {
			PradoUnit::invoke($extractor, '_openRead');
		}
		$temp = $this->base . '/temp.tar';
		file_put_contents($temp, 'temp');
		PradoUnit::invoke($extractor, 'setTempPath', $temp);
		$extractor->setRetainTempFile($retain);
		$closed = PradoUnit::invoke($extractor, '_close', $force);
		if ($format !== 'bz2') {
			// bzclose() of the bz2 extension on PHP 8.6 returns false.
			$this->assertSame($format !== null, $closed);
		}
		$this->assertSame($kept, file_exists($temp));
		$this->assertFalse(PradoUnit::invoke($extractor, '_readBlock'), 'The archive is closed.');
	}

	public function testErrorFallsBackToException()
	{
		$extractor = new TTarFileExtractor($this->tarFile);
		foreach (['\Prado\Missing\TNoSuchException', TTarFailureTestException::class, '\Exception'] as $class) {
			$extractor->setExceptionClass($class);
			try {
				PradoUnit::invoke($extractor, '_error', 'message');
				$this->fail('_error() returned.');
			} catch (\Exception $e) {
				$this->assertSame(\Exception::class, get_class($e));
				$this->assertSame('message', $e->getMessage());
			}
		}
	}

	public function testSortManifestPutsADirectoryBeforeAFileOfTheSameName()
	{
		$extractor = new TTarFileExtractor($this->tarFile);
		foreach ([['foo' => 1, 'foo/' => 2, 'a' => 3], ['foo/' => 2, 'foo' => 1, 'a' => 3]] as $manifest) {
			(new \ReflectionMethod($extractor, '_sortManifest'))->invokeArgs($extractor, [&$manifest]);
			$this->assertSame(['a', 'foo/', 'foo'], array_keys($manifest));
		}
	}
}

/**
 * An exception class whose constructor does not take a message.
 */
class TTarFailureTestException extends \Exception
{
	public function __construct(array $data)
	{
		parent::__construct(implode(',', $data));
	}
}

/**
 * A TTarFileExtractor whose filesystem steps fail or pause where the test says.
 */
class TTarFailureTestExtractor extends TTarFileExtractor
{
	/** @var ?string The directory whose {@see _dirCheck()} returns false. */
	public static ?string $dirCheckFails = null;

	/** @var ?string The backup directory name; null uses the default. */
	public static ?string $backupDirName = null;

	/** @var ?string The parent of the staging directory; null uses the default. */
	public static ?string $stagingParent = null;

	/** @var ?string The entry name at which {@see processLongHeader()} stops the reading. */
	public static ?string $stopAt = null;

	/** @var ?\Closure Called with the staging directory when it is ready. */
	public static ?\Closure $onStagingReady = null;

	public static function reset(): void
	{
		self::$dirCheckFails = self::$backupDirName = self::$stagingParent = self::$stopAt = null;
		self::$onStagingReady = null;
	}

	protected function _dirCheck(string $p_dir, ?int $workingMode = null): bool
	{
		if ($p_dir === self::$dirCheckFails) {
			return false;
		}
		return parent::_dirCheck($p_dir, $workingMode);
	}

	protected function _backup_dir_name(): string
	{
		return self::$backupDirName ?? parent::_backup_dir_name();
	}

	protected function _staging_directory(string $p_destPath): string
	{
		return self::$stagingParent ?? parent::_staging_directory($p_destPath);
	}

	protected function processLongHeader(array &$v_header): bool
	{
		if ($v_header['tarpath'] === self::$stopAt) {
			return true;
		}
		return parent::processLongHeader($v_header);
	}

	protected function _onStagingReady(string $stagingDir, array $stagingManifest): void
	{
		if (self::$onStagingReady !== null) {
			(self::$onStagingReady)($stagingDir);
		}
	}
}
