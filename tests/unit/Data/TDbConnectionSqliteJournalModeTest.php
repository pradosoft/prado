<?php

namespace Prado\Test\Unit\Data;

use Prado\Data\TDbConnection;
use Prado\Data\TDbSqliteJournalMode;
use Prado\Exceptions\TDbException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Prado;
use Prado\Util\Log\TLogger;

/**
 * TDbConnection.SqliteJournalMode: the journal mode a SQLite connection sets when it opens, and its
 * fallback when the database's directory is read-only.  Each test works in a directory of its own.
 */
class TDbConnectionSqliteJournalModeTest extends \PHPUnit\Framework\TestCase
{
	private string $_dir;

	/** @var TDbConnection[] the connections to close after the test */
	private array $_connections = [];

	protected function setUp(): void
	{
		$this->_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'prado_journal_' . getmypid() . '_' . bin2hex(random_bytes(4));
		mkdir($this->_dir);
		Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbConnection::class);
	}

	protected function tearDown(): void
	{
		foreach ($this->_connections as $connection) {
			$connection->setActive(false);
		}
		$this->_connections = [];
		chmod($this->_dir, 0755);
		foreach (glob($this->_dir . DIRECTORY_SEPARATOR . '*') as $file) {
			chmod($file, 0644);
			unlink($file);
		}
		rmdir($this->_dir);
		Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbConnection::class);
	}

	private function file(): string
	{
		return $this->_dir . DIRECTORY_SEPARATOR . 'journal.db';
	}

	private function connect(?string $mode = null, bool $active = true): TDbConnection
	{
		$connection = $this->_connections[] = new TDbConnection('sqlite:' . $this->file());
		if ($mode !== null) {
			$connection->setSqliteJournalMode($mode);
		}
		$connection->setActive($active);
		return $connection;
	}

	/**
	 * Creates the database with a table and a row in the journal mode, and closes it.
	 */
	private function createDatabase(string $mode): void
	{
		$pdo = new \PDO('sqlite:' . $this->file());
		$pdo->exec('PRAGMA journal_mode = ' . $mode);
		$pdo->exec('CREATE TABLE t (v INTEGER)');
		$pdo->exec('INSERT INTO t VALUES (1)');
	}

	/**
	 * Makes the test directory read-only, or skips the test where a file can still be created in it,
	 * as on Windows or for root.
	 */
	private function readOnlyDirectory(): void
	{
		chmod($this->_dir, 0555);
		clearstatcache();
		$probe = $this->_dir . DIRECTORY_SEPARATOR . 'probe';
		if (@file_put_contents($probe, '') !== false) {
			unlink($probe);
			$this->markTestSkipped('The directory stays writable: the process ignores directory permissions.');
		}
	}

	/**
	 * @return string[] the warnings TDbConnection logged during the test
	 */
	private function warnings(): array
	{
		return array_column(Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbConnection::class), 0);
	}

	private function rowCount(TDbConnection $connection): int
	{
		return (int) $connection->createCommand('SELECT COUNT(*) FROM t')->queryScalar();
	}

	public function testThePropertyNamesAJournalMode(): void
	{
		$connection = new TDbConnection('sqlite:' . $this->file());
		self::assertSame('', $connection->getSqliteJournalMode(), 'the file keeps its mode by default');
		$connection->setSqliteJournalMode('wal');
		self::assertSame(TDbSqliteJournalMode::Wal, $connection->getSqliteJournalMode(), 'any case names the mode');
		$connection->setSqliteJournalMode(null);
		self::assertSame('', $connection->getSqliteJournalMode());
		self::assertNull($connection->getDatabaseSqliteJournalMode(), 'an inactive connection has no journal mode');
		$this->expectException(TInvalidDataValueException::class);
		$connection->setSqliteJournalMode('Off');
	}

	public function testAnEmptyModeKeepsTheModeOfTheFile(): void
	{
		$this->createDatabase('WAL');
		$connection = $this->connect();
		self::assertSame('wal', $connection->getDatabaseSqliteJournalMode(), 'the file stores WAL');
		$connection->setSqliteJournalMode(TDbSqliteJournalMode::Truncate);
		self::assertSame('truncate', $connection->getDatabaseSqliteJournalMode());
		$connection->setActive(false);
		self::assertSame('delete', $this->connect()->getDatabaseSqliteJournalMode(), 'a rollback mode lasts for its connection');
	}

	public function testOpeningSetsTheJournalMode(): void
	{
		$connection = $this->connect(TDbSqliteJournalMode::Wal);
		self::assertSame('wal', $connection->getDatabaseSqliteJournalMode());
		$connection->createCommand('CREATE TABLE t (v INTEGER)')->execute();
		self::assertFileExists($this->file() . '-wal');
		self::assertFileExists($this->file() . '-shm');
		self::assertSame([], $this->warnings());
	}

	public function testAnActiveConnectionSetsTheModeAtOnce(): void
	{
		$connection = $this->connect(TDbSqliteJournalMode::Wal);
		$connection->setSqliteJournalMode(TDbSqliteJournalMode::Delete);
		self::assertSame('delete', $connection->getDatabaseSqliteJournalMode());
		$connection->setSqliteJournalMode('');
		self::assertSame('delete', $connection->getDatabaseSqliteJournalMode(), 'an empty mode changes nothing');
	}

	public function testAnInMemoryDatabaseKeepsItsJournalQuietly(): void
	{
		$connection = $this->_connections[] = new TDbConnection('sqlite::memory:');
		$connection->setSqliteJournalMode(TDbSqliteJournalMode::Wal);
		$connection->setActive(true);
		self::assertSame('memory', $connection->getDatabaseSqliteJournalMode());
		self::assertSame([], $this->warnings());
	}

	public function testAModeTheFileCannotTakeIsKeptWithAWarning(): void
	{
		$this->createDatabase('DELETE');
		chmod($this->file(), 0444);
		clearstatcache();
		if (is_writable($this->file())) {
			$this->markTestSkipped('The file stays writable: the process ignores file permissions.');
		}
		$connection = $this->connect(TDbSqliteJournalMode::Wal);
		self::assertSame('delete', $connection->getDatabaseSqliteJournalMode());
		self::assertSame(1, $this->rowCount($connection), 'the read-only database reads');
		$warnings = $this->warnings();
		self::assertCount(1, $warnings);
		self::assertStringContainsString("kept the 'delete' journal mode; 'wal' was requested", $warnings[0]);
	}

	public function testAReadOnlyDirectoryFallsBackToTheMemoryJournal(): void
	{
		$this->createDatabase('DELETE');
		$this->readOnlyDirectory();
		$connection = $this->connect(TDbSqliteJournalMode::Wal);
		self::assertSame('memory', $connection->getDatabaseSqliteJournalMode());
		$connection->createCommand('INSERT INTO t VALUES (2)')->execute();
		self::assertSame(2, $this->rowCount($connection), 'writes continue');
		$warnings = $this->warnings();
		self::assertCount(1, $warnings);
		self::assertStringContainsString("uses the 'memory' journal: its directory cannot create the 'delete' journal file", $warnings[0]);
	}

	public function testAReadOnlyDirectoryReusesAnExistingJournalFile(): void
	{
		$this->createDatabase('PERSIST');
		self::assertFileExists($this->file() . '-journal');
		$this->readOnlyDirectory();
		$connection = $this->connect(TDbSqliteJournalMode::Delete);
		self::assertSame('persist', $connection->getDatabaseSqliteJournalMode());
		$connection->createCommand('INSERT INTO t VALUES (2)')->execute();
		self::assertSame(2, $this->rowCount($connection));
		self::assertCount(1, $this->warnings());

		$truncate = $this->connect(TDbSqliteJournalMode::Truncate);
		self::assertSame('truncate', $truncate->getDatabaseSqliteJournalMode(), 'truncate reuses the existing file');
		$truncate->createCommand('INSERT INTO t VALUES (3)')->execute();
		self::assertSame([], $this->warnings());
	}

	public function testAWalDatabaseWithItsFilesWorksInAReadOnlyDirectory(): void
	{
		$holder = $this->connect(TDbSqliteJournalMode::Wal);
		$holder->createCommand('CREATE TABLE t (v INTEGER)')->execute();
		$this->readOnlyDirectory();
		$connection = $this->connect(TDbSqliteJournalMode::Wal);
		self::assertSame('wal', $connection->getDatabaseSqliteJournalMode());
		$connection->createCommand('INSERT INTO t VALUES (1)')->execute();
		self::assertSame(1, $this->rowCount($holder));
		self::assertSame([], $this->warnings());
	}

	public function testAClosedWalDatabaseInAReadOnlyDirectoryNamesTheDirectory(): void
	{
		$this->createDatabase('WAL');
		self::assertFileDoesNotExist($this->file() . '-wal', 'closing removes the WAL files');
		$this->readOnlyDirectory();
		try {
			$this->connect();
			self::fail('the database opened');
		} catch (TDbException $e) {
			self::assertSame('dbconnection_sqlite_directory_readonly', $e->getErrorCode());
			self::assertStringContainsString("read-only directory '{$this->_dir}'", $e->getMessage());
		}
	}
}
