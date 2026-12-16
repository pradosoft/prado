<?php

namespace Prado\Test\Unit;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TPhpErrorException;
use Prado\TApplicationStatePersister;
use Prado\Test\Unit\Harness\Caching\TTestArrayCache;
use Prado\Test\Unit\Harness\TTestApplication;

/**
 * Tests for {@see \Prado\TApplicationStatePersister}.
 *
 * Each test runs against a {@see TTestApplication} rooted in its own temporary
 * directory so the state file lives in a disposable runtime path.
 */
class TApplicationStatePersisterTest extends TestCase
{
	private string $_tmpDir;
	private TTestApplication $_app;
	private TApplicationStatePersister $_persister;

	protected function setUp(): void
	{
		$this->_tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tasp_' . uniqid('', true);
		mkdir($this->_tmpDir, 0o777, true);
		$this->_app = new TTestApplication($this->_tmpDir);
		$this->_persister = new TApplicationStatePersister();
	}

	protected function tearDown(): void
	{
		$this->_app->restoreApplication();
		$runtime = $this->_app->getRuntimePath();
		foreach ([$runtime . DIRECTORY_SEPARATOR . 'global.cache', $runtime . DIRECTORY_SEPARATOR . 'fxevent.cache'] as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}
		if (is_dir($runtime)) {
			rmdir($runtime);
		}
		rmdir($this->_tmpDir);
	}

	private function stateFile(): string
	{
		return $this->_app->getRuntimePath() . DIRECTORY_SEPARATOR . 'global.cache';
	}

	public function testLoad_noCacheNoFile_returnsNull(): void
	{
		$this->assertNull($this->_persister->load());
	}

	public function testLoad_emptyStateFile_returnsNull(): void
	{
		file_put_contents($this->stateFile(), '');
		$this->assertNull($this->_persister->load());
	}

	public function testLoad_cacheMissEmptyStateFile_returnsNull(): void
	{
		$this->_app->setCache(new TTestArrayCache());
		file_put_contents($this->stateFile(), '');

		$this->assertNull($this->_persister->load());
	}

	public function testSave_replacesStateFile_leavesNoTempFile(): void
	{
		$this->_persister->save(['x' => 1]);
		$this->_persister->save(['x' => 2]);

		$this->assertSame(serialize(['x' => 2]), file_get_contents($this->stateFile()));
		$this->assertSame([], glob($this->stateFile() . '.*'));
	}

	public function testSave_renameFails_throwsAndRemovesTempFile(): void
	{
		mkdir($this->stateFile());
		try {
			$this->_persister->save(['x' => 1]);
			$this->fail('save() over a directory must fail.');
		} catch (TPhpErrorException $e) {
			$this->assertSame([], glob($this->stateFile() . '.*'));
		} finally {
			rmdir($this->stateFile());
		}
	}

	public function testSaveThenLoad_roundTrips(): void
	{
		$state = ['k' => ['nested' => true], 'n' => 5];
		$this->_persister->save($state);
		$this->assertSame($state, $this->_persister->load());
	}
}
