<?php

namespace Prado\Test\Unit\Caching;

use Prado\Caching\TDbCache;
use Prado\Data\TDbDriver;
use Prado\TApplication;
use Prado\Test\Unit\PradoUnit;

/**
 * Runs TDbCache against PostgreSQL; the test is skipped when the server is not available.
 */
class TDbCachePgsqlTest extends \PHPUnit\Framework\TestCase
{
	private const TABLE = 'pradocache_pgsqltest';

	private ?TDbCache $_cache = null;

	protected function setUp(): void
	{
		$conn = PradoUnit::setupPgsqlConnection('prado_unitest');
		if (!($conn instanceof \Prado\Data\TDbConnection)) {
			$this->markTestSkipped('PostgreSQL is not available.');
		}
		$conn->createCommand('DROP TABLE IF EXISTS ' . self::TABLE)->execute();
		$conn->setActive(false);

		new TApplication(__DIR__ . '/../Data/SqlMap/app', false, TApplication::CONFIG_TYPE_PHP);

		$this->_cache = new TDbCache();
		$this->_cache->setPrimaryCache(false);
		$this->_cache->setCacheTableName(self::TABLE);
		$this->_cache->setConnectionString('pgsql:host=localhost;dbname=prado_unitest');
		$this->_cache->setUsername('prado_unitest');
		$this->_cache->setPassword('prado_unitest');
		$this->_cache->init(null);
	}

	protected function tearDown(): void
	{
		if ($this->_cache !== null) {
			$db = $this->_cache->getDbConnection();
			$db->createCommand('DROP TABLE IF EXISTS ' . self::TABLE)->execute();
			$this->_cache->deactivateDbConnection(true);
			$this->_cache = null;
		}
	}

	public function testSetStoresAndReplacesAValueOnPostgreSql()
	{
		$this->assertSame(TDbDriver::DRIVER_PGSQL, $this->_cache->getDbConnection()->getDriverName());
		$this->assertTrue($this->_cache->set('key', 'first'));
		$this->assertSame('first', $this->_cache->get('key'));
		$this->assertTrue($this->_cache->set('key', 'second', 60));
		$this->assertSame('second', $this->_cache->get('key'));
	}
}
