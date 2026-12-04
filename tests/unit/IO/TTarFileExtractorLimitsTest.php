<?php

namespace Prado\Test\Unit\IO;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTarFileExtractor;
use Prado\Test\Unit\Harness\IO\TarTestHelper;

/**
 * Sizes and metadata the archive declares stay within the extractor's limits.
 */
class TTarFileExtractorLimitsTest extends TestCase
{
	private string $base = '';
	private string $dest = '';
	private string $tarFile = '';

	protected function setUp(): void
	{
		$this->base = sys_get_temp_dir() . '/prado_tar_limits_' . uniqid();
		$this->dest = $this->base . '/dest';
		mkdir($this->dest, 0777, true);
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

	/**
	 * A GNU long-name block that declares $size bytes; only one data block follows,
	 * since the limit applies before the data is read.
	 */
	private function longNameBlock(int $size): string
	{
		$name = str_repeat('a', 200) . "\x00";
		return TarTestHelper::header('././@LongLink', $size, 'L', '', 0, 0, 0, 0, '', '')
			. str_pad($name, 512, "\x00");
	}

	public function testLongNameAboveTheLimitIsRefused(): void
	{
		$extractor = $this->writeTar([
			$this->longNameBlock(TTarFileExtractor::MAX_LONG_NAME_LENGTH + 1),
			TarTestHelper::entry('short.txt', 'x'),
		]);
		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('exceeds the limit of ' . TTarFileExtractor::MAX_LONG_NAME_LENGTH);
		$extractor->getManifest();
	}

	public function testLongNameBelowTheLimitIsRead(): void
	{
		$name = str_repeat('d/', 2000) . 'file.txt';
		[$long, $real] = TarTestHelper::gnuLongNamePair($name, 'content');
		$extractor = $this->writeTar([$long, $real]);
		$this->assertArrayHasKey($name, $extractor->getManifest());
	}

	public function testAtomicMergeLeavesASymlinkTargetUnchanged(): void
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('Symlink creation requires elevated privileges on Windows.');
		}
		mkdir($this->dest . '/existing', 0o700);
		touch($this->dest . '/existing', 1000000000);
		$extractor = $this->writeTar([TarTestHelper::entry('lnk', '', '2', 'existing', 0o644, 0, 0, 1700000000)]);
		$extractor->setAtomic(true);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertTrue(is_link($this->dest . '/lnk'));
		clearstatcache();
		$this->assertSame(0o700, fileperms($this->dest . '/existing') & 0o7777);
		$this->assertSame(1000000000, filemtime($this->dest . '/existing'));
	}

	public function testSpecialModeBitsAreDroppedUnlessPreserved(): void
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('POSIX mode bits only.');
		}
		// Within Prado, directories take Prado::getDefaultDirPermissions(), so a file shows the mask.
		$entries = [TarTestHelper::entry('d/suid', 'x', '0', '', 0o4755)];
		$extractor = $this->writeTar($entries);
		$this->assertFalse($extractor->getPreservePermissions());
		$this->assertTrue($extractor->extract($this->dest));
		clearstatcache();
		$this->assertSame(0o755, fileperms($this->dest . '/d/suid') & 0o7777);

		$this->removeDirectory($this->dest);
		mkdir($this->dest);
		$extractor = $this->writeTar($entries);
		$extractor->setAtomic(true);
		$this->assertTrue($extractor->extract($this->dest));
		clearstatcache();
		$this->assertSame(0o755, fileperms($this->dest . '/d/suid') & 0o7777);

		$this->removeDirectory($this->dest);
		mkdir($this->dest);
		$extractor = $this->writeTar($entries);
		$this->assertSame($extractor, $extractor->setPreservePermissions(true));
		$this->assertTrue($extractor->extract($this->dest));
		clearstatcache();
		$this->assertSame(0o4755, fileperms($this->dest . '/d/suid') & 0o7777);
	}

	public static function longNameWithoutEntryProvider(): array
	{
		return [
			'end of file' => [''],
			'end-of-archive blocks' => [str_repeat("\x00", 1024)],
		];
	}

	/**
	 * @dataProvider longNameWithoutEntryProvider
	 */
	public function testLongNameWithoutAFollowingEntryIsRefused(string $tail): void
	{
		[$long] = TarTestHelper::gnuLongNamePair(str_repeat('a', 150) . '.txt', 'x');
		file_put_contents($this->tarFile, $long . $tail);
		foreach (['getManifest', 'extract'] as $method) {
			$extractor = new TTarFileExtractor($this->tarFile);
			try {
				$method === 'extract' ? $extractor->extract($this->dest) : $extractor->getManifest();
				$this->fail("{$method}() accepted a GNU long name without an entry.");
			} catch (\Exception $e) {
				$this->assertSame('No entry follows the GNU long name', $e->getMessage());
			}
		}
		$this->assertSame(['.', '..'], scandir($this->dest), 'Nothing is extracted.');
	}

	public static function emptyLongNameProvider(): array
	{
		return [
			'size 0' => [TarTestHelper::header('././@LongLink', 0, 'L', '', 0, 0, 0, 0, '', '')],
			'NUL bytes' => [TarTestHelper::header('././@LongLink', 512, 'L', '', 0, 0, 0, 0, '', '') . str_repeat("\x00", 512)],
		];
	}

	/**
	 * @dataProvider emptyLongNameProvider
	 */
	public function testEmptyLongNameIsRefused(string $long): void
	{
		TarTestHelper::writeTar($this->tarFile, [$long, TarTestHelper::entry('a.txt', 'x'), TarTestHelper::entry('b.txt', 'y')]);
		foreach (['getManifest', 'extract'] as $method) {
			$extractor = new TTarFileExtractor($this->tarFile);
			try {
				$method === 'extract' ? $extractor->extract($this->dest) : $extractor->getManifest();
				$this->fail("{$method}() accepted an empty GNU long name.");
			} catch (\Exception $e) {
				$this->assertSame('The GNU long name is empty', $e->getMessage());
			}
		}
		$this->assertSame(['.', '..'], scandir($this->dest), 'Nothing is extracted.');
	}

	/**
	 * A GNU long-name ('L') or long-link ('K') header block carrying $data.
	 */
	private function longBlock(string $type, string $data): string
	{
		$data .= "\x00";
		return TarTestHelper::header('././@LongLink', strlen($data), $type, '', 0, 0, 0, 0, '', '')
			. str_pad($data, (int) ceil(strlen($data) / 512) * 512, "\x00");
	}

	public static function longNameAndLinkProvider(): array
	{
		$target = str_repeat('t', 130) . '.txt';
		return [
			'symlink, long link first' => ['2', '../' . $target, ['K', 'L']],
			'symlink, long name first' => ['2', '../' . $target, ['L', 'K']],
			'hard link, long link first' => ['1', $target, ['K', 'L']],
			'hard link, long name first' => ['1', $target, ['L', 'K']],
		];
	}

	/**
	 * @dataProvider longNameAndLinkProvider
	 */
	public function testLongNameAndLongLinkApplyToOneEntry(string $typeflag, string $link, array $order): void
	{
		$target = str_repeat('t', 130) . '.txt';
		$name = str_repeat('n', 120) . '/lnk';
		$blocks = [$this->longBlock('L', $target), TarTestHelper::entry(substr($target, 0, 100), 'T')];
		foreach ($order as $type) {
			$blocks[] = $this->longBlock($type, $type === 'L' ? $name : $link);
		}
		$blocks[] = TarTestHelper::entry(substr($name, 0, 100), '', $typeflag, substr($link, 0, 100));

		$extractor = $this->writeTar($blocks);
		$this->assertEqualsCanonicalizing([$target, $name], array_keys($extractor->getManifest()));
		$this->assertSame((int) $typeflag, $extractor->getManifestTypeFlag($name));
		$this->assertSame($link, $extractor->getManifestTarLink($name));
		$this->assertTrue($extractor->getManifestIsSafe($name));

		if ($typeflag === '2' && DIRECTORY_SEPARATOR === '\\') {
			return;	// Symlink creation requires elevated privileges on Windows.
		}
		$extractor = $this->writeTar($blocks);
		$this->assertTrue($extractor->extract($this->dest));
		$this->assertSame(['.', '..', str_repeat('n', 120), $target], scandir($this->dest));
		$this->assertSame($typeflag === '2', is_link($this->dest . '/' . $name));
		$this->assertSame('T', file_get_contents($this->dest . '/' . $name));
	}

	public function testLongLinkAfterALongNameIsLimited(): void
	{
		$extractor = $this->writeTar([
			$this->longBlock('L', str_repeat('n', 120)),
			TarTestHelper::header('././@LongLink', TTarFileExtractor::MAX_LONG_NAME_LENGTH + 1, 'K', '', 0, 0, 0, 0, '', ''),
			TarTestHelper::entry('lnk', '', '2', 'a.txt'),
		]);
		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('exceeds the limit of ' . TTarFileExtractor::MAX_LONG_NAME_LENGTH);
		$extractor->getManifest();
	}

	public function testLongNameAndLongLinkWithoutAFollowingEntryAreRefused(): void
	{
		$extractor = $this->writeTar([$this->longBlock('K', str_repeat('t', 130)), $this->longBlock('L', str_repeat('n', 120))]);
		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('No entry follows the GNU long name');
		$extractor->getManifest();
	}
}
