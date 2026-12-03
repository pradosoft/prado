<?php

/**
 * TDbCacheDriverTestTrait trait file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness\Traits;

use Prado\Caching\TDbCache;
use Prado\Data\TDbConnection;
use Prado\Data\TDbDriver;
use Prado\Exceptions\TDbException;
use Prado\Prado;
use Prado\Test\Unit\Harness\Caching\TTestDbCache;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\Log\TLogger;

/**
 * TDbCacheDriverTestTrait runs {@see \Prado\Caching\TDbCache} against a live database
 * server: it creates its table, stores, replaces, adds, deletes, and expires values, keeps
 * binary and large values intact, stores an expiry after 2038, and logs a 32-bit `expire` column
 * of a table created before 4.4.0, changing it when AutoUpgradeCacheTable is true. A test class in a `DbSpecific` suite uses it and
 * names its driver through {@see PradoUnitDataConnectionTrait::getDbDriver()}. The table
 * is named for the process and dropped after each test.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TDbCacheDriverTestTrait
{
	use PradoUnitDataConnectionTrait;

	private ?TTestApplication $_cacheApp = null;
	private ?TTestDbCache $_driverCache = null;
	private string $_cacheTable = '';

	protected function getTestTables(): array
	{
		return [];
	}

	protected function setUp(): void
	{
		if ($this->setUpConnection() === null) {
			$this->markTestSkipped('No ' . $this->getDbDriver() . ' connection.');
		}
		$this->_cacheApp = new TTestApplication();
		$this->_cacheTable = 'pradocache_' . getmypid();
		$this->dropCacheTable();
	}

	protected function tearDown(): void
	{
		if ($this->_driverCache !== null) {
			$this->_driverCache->deactivateDbConnection(true);
			$this->_driverCache = null;
			$this->dropCacheTable();
		}
		$this->_cacheApp?->restoreApplication();
		$this->_cacheApp = null;
	}

	/**
	 * Drops the cache table when it exists, on a connection of its own.
	 */
	private function dropCacheTable(): void
	{
		$conn = $this->setUpConnection();
		try {
			$conn->createCommand('DROP TABLE ' . $this->_cacheTable)->execute();
		} catch (TDbException $e) {
		}
		$conn->setActive(false);
	}

	/**
	 * @param bool $autoUpgrade the cache's AutoUpgradeCacheTable.
	 * @param ?TDbConnection $conn the connection of the cache, or null for a new one.
	 * @return TTestDbCache an initialized cache on this driver's server, in this test's table.
	 */
	private function driverCache(bool $autoUpgrade = false, ?TDbConnection $conn = null): TTestDbCache
	{
		$conn ??= $this->setUpConnection();
		$cache = new class ($conn) extends TTestDbCache {
			public function __construct(private TDbConnection $_testConnection)
			{
				parent::__construct();
			}

			protected function getCustomDbConnection(): ?TDbConnection
			{
				return $this->_testConnection;
			}
		};
		$cache->setPrimaryCache(false);
		$cache->setCacheTableName($this->_cacheTable);
		$cache->setAutoUpgradeCacheTable($autoUpgrade);
		$cache->init(null);
		return $this->_driverCache = $cache;
	}

	private function countRows(TTestDbCache $cache): int
	{
		return (int) $cache->getDbConnection()->createCommand('SELECT COUNT(*) FROM ' . $this->_cacheTable)->queryScalar();
	}

	public function testSetCreatesTheTableAndReplacesAValue(): void
	{
		$cache = $this->driverCache();
		$this->assertTrue($cache->set('key', 'first'));
		$this->assertTrue($cache->set('key', 'second', 60));
		$this->assertSame('second', $cache->get('key'));
		$this->assertSame(1, $this->countRows($cache));
	}

	public function testAddStoresOnlyAnAbsentKey(): void
	{
		$cache = $this->driverCache();
		$this->assertTrue($cache->add('key', 'first'));
		$this->assertFalse($cache->add('key', 'second'));
		$this->assertSame('first', $cache->get('key'));
	}

	public function testDeleteAndFlush(): void
	{
		$cache = $this->driverCache();
		$cache->set('a', 'one');
		$cache->set('b', 'two');
		$this->assertTrue($cache->delete('a'));
		$this->assertFalse($cache->get('a'));
		$this->assertSame('two', $cache->get('b'));
		$this->assertTrue($cache->flush());
		$this->assertSame(0, $this->countRows($cache));
	}

	public function testBinaryValuesRoundTrip(): void
	{
		$cache = $this->driverCache();
		$binary = implode('', array_map('chr', range(0, 255)));
		$this->assertTrue($cache->set('binary', $binary));
		$this->assertSame($binary, $cache->get('binary'));
		$this->assertTrue($cache->add('added', $binary));
		$this->assertSame($binary, $cache->get('added'));
	}

	public function testLargeValuesRoundTrip(): void
	{
		$cache = $this->driverCache();
		$large = str_repeat('0123456789abcdef', 8_192);
		$this->assertTrue($cache->set('large', $large));
		$read = $cache->get('large');
		if ($read === false && $this->getDbDriver() === TDbDriver::DRIVER_IBM) {
			$this->markTestSkipped('pdo_ibm fetches a BLOB of about 64 KiB or more as NULL, which TDbCache reads as a miss.');
		}
		$this->assertSame($large, $read);
	}

	public function testAnExpiredValueIsAMissAndIsFlushed(): void
	{
		$cache = $this->driverCache();
		$cache->fakeNow = 1_000_000;
		$cache->set('expiring', 'v', 10);
		$cache->set('lasting', 'v');
		$cache->fakeNow = 1_000_011;
		$this->assertFalse($cache->get('expiring'));
		$cache->flushCacheExpired(true);
		$this->assertSame(1, $this->countRows($cache));
	}

	public function testAnExpiryAfter2038IsStoredReadAndFlushed(): void
	{
		$cache = $this->driverCache();
		$cache->fakeNow = 2_200_000_000;
		$this->assertTrue($cache->set('set', 'one', 30));
		$this->assertTrue($cache->add('added', 'two', 30));
		$this->assertSame('one', $cache->get('set'));
		$this->assertSame('two', $cache->get('added'));
		$expire = $cache->getDbConnection()->createCommand('SELECT MAX(expire) FROM ' . $this->_cacheTable)->queryScalar();
		$this->assertSame(2_200_000_030, (int) $expire);
		$cache->fakeNow = 2_200_000_031;
		$this->assertFalse($cache->get('set'));
		$cache->flushCacheExpired(true);
		$this->assertSame(0, $this->countRows($cache));
	}

	public function testTheCleanupChangesA32BitExpireColumnWhenAutoUpgradeIsTrue(): void
	{
		$driver = $this->getDbDriver();
		$types = new TTestDbCache();
		[$keyType, $valueType] = PradoUnit::invoke($types, 'getColumnTypes', $driver);
		$valueColumn = PradoUnit::invoke($types, 'getValueColumn', $driver);
		$conn = $this->setUpConnection();
		$conn->createCommand("CREATE TABLE {$this->_cacheTable} (itemkey {$keyType} NOT NULL PRIMARY KEY, {$valueColumn} {$valueType}, expire INTEGER)")->execute();
		$conn->createCommand("CREATE INDEX IX_{$this->_cacheTable}_expire ON {$this->_cacheTable} (expire)")->execute();

		$logged = $this->driverCache(false, $conn);
		$logged->getApplication()->setGlobalState(PradoUnit::invoke($logged, 'getTableStateKey', 'expire'), false);
		$is32Bit = !in_array($driver, [TDbDriver::DRIVER_SQLITE, TDbDriver::DRIVER_OCI], true);
		Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbCache::class);
		$logged->flushCacheExpired(true);
		$this->assertCount($is32Bit ? 1 : 0, Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbCache::class));
		$this->assertSame($is32Bit, PradoUnit::invoke($logged, 'getIsExpireColumn32Bit'));

		$cache = $this->driverCache(true, $conn);
		$cache->flushCacheExpired(true);
		$this->assertCount($is32Bit ? 1 : 0, Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbCache::class));
		$this->assertFalse(PradoUnit::invoke($cache, 'getIsExpireColumn32Bit'));
		$cache->fakeNow = 2_200_000_000;
		$this->assertTrue($cache->set('key', 'value', 30));
		$this->assertSame('value', $cache->get('key'));
	}

	public function testAMissingTableIsCreatedAgain(): void
	{
		$cache = $this->driverCache();
		$this->assertTrue($cache->set('key', 'first'));
		$cache->getDbConnection()->createCommand('DROP TABLE ' . $this->_cacheTable)->execute();
		$this->assertTrue($cache->set('key', 'second'));
		$this->assertSame('second', $cache->get('key'));
	}

	public function testSetJoinsTheCurrentTransaction(): void
	{
		$cache = $this->driverCache();
		$cache->set('key', 'first');
		$transaction = $cache->getDbConnection()->beginTransaction();
		$this->assertTrue($cache->set('key', 'second'));
		$this->assertSame($transaction, $cache->getDbConnection()->getCurrentTransaction());
		$transaction->rollback();
		$this->assertSame('first', $cache->get('key'));
	}
}
