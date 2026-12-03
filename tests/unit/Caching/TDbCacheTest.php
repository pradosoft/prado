<?php

namespace Prado\Test\Unit\Caching;

use Prado\Caching\TDbCache;
use Prado\Data\TDbConnection;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Test\Unit\Harness\Caching\TTestDbCache;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Prado;
use Prado\Util\Log\TLogger;
use Prado\Test\Unit\PradoUnit;

if (!defined('TEST_CACHE_DB_DIR')) {
	define('TEST_CACHE_DB_DIR', __DIR__ . '/../Data/db');
}

/**
 * A SQLite connection that reports a driver without an upsert, so TDbCache stores
 * through its delete-and-insert transaction.
 */
class TDbCacheTestOdbcConnection extends TDbConnection
{
	public function getDriverName()
	{
		return 'odbc';
	}
}

/**
 * A TDbCache whose availability is switchable and whose connection can be an
 * {@see TDbCacheTestOdbcConnection}.
 */
class TDbCacheTestCache extends TTestDbCache
{
	public static bool $available = true;
	public bool $odbc = false;

	public static function getIsAvailable(): bool
	{
		return static::$available;
	}

	protected function getCustomDbConnection(): ?TDbConnection
	{
		if (!$this->odbc) {
			return parent::getCustomDbConnection();
		}
		$db = new TDbCacheTestOdbcConnection();
		$db->setConnectionString($this->getConnectionString());
		return $db;
	}
}

/**
 * A TDbCache whose `expire` column check and upgrade statements can be replaced.
 */
class TDbCacheTestExpireCache extends TDbCacheTestCache
{
	public ?bool $is32Bit = null;
	public ?array $upgradeSql = null;
	public ?\Exception $checkError = null;
	public int $checks = 0;

	protected function getIsExpireColumn32Bit(): bool
	{
		$this->checks++;
		if ($this->checkError !== null) {
			throw $this->checkError;
		}
		return $this->is32Bit ?? parent::getIsExpireColumn32Bit();
	}

	protected function getExpireColumnUpgradeSql(string $driver): array
	{
		return $this->upgradeSql ?? parent::getExpireColumnUpgradeSql($driver);
	}
}

class TDbCacheTest extends \PHPUnit\Framework\TestCase
{
	private $_cache;
	private $_dbDir;
	private $_dbFile;
	private $_dbFiles = [];
	private ?TTestApplication $_app = null;

	protected function setUp(): void
	{
		$this->_dbDir = TEST_CACHE_DB_DIR;
		if (!is_dir($this->_dbDir)) {
			mkdir($this->_dbDir, 0777, true);
		}
		$this->_dbFile = $this->_dbDir . '/test_cache.db';
		$this->_dbFiles = [$this->_dbFile];

		$this->_app = new TTestApplication();
		$this->_app->setRuntimePath($this->_dbDir);

		$this->_cache = new TDbCache();
		$this->_cache->setPrimaryCache(false);
	}

	protected function tearDown(): void
	{
		TDbCacheTestCache::$available = true;
		if ($this->_cache && $this->_cache->getHasDbConnection()) {
			$this->_cache->flush();
			$this->_cache->deactivateDbConnection(true);
			$this->_cache = null;
		}
		foreach($this->_dbFiles as $dbFile) {
			@unlink($dbFile);
		}
		$this->_app?->restoreApplication();
		$this->_app = null;
	}

	protected function initCache(): void
	{
		$this->_dbFiles[] = $this->_dbFile;
		$this->_cache->setConnectionString('sqlite:' . $this->_dbFile);
		$this->_cache->init(null);
	}

	public function testInit()
	{
		$this->_cache->init(null);
		$this->assertInstanceOf(TDbCache::class, $this->_cache);
	}

	public function testDefaultValues()
	{
		$this->_cache->init(null);

		$this->assertEquals('pradocache', $this->_cache->getCacheTableName());
		$this->assertTrue($this->_cache->getAutoCreateCacheTable());
		$this->assertFalse($this->_cache->getAutoUpgradeCacheTable());
		$this->assertEquals(60, $this->_cache->getFlushInterval());
		$this->assertEquals('', $this->_cache->getConnectionString());
		$this->assertEquals('', $this->_cache->getUsername());
		$this->assertEquals('', $this->_cache->getPassword());
	}

	public function testCacheTableName()
	{
		$this->_cache->setCacheTableName('custom_cache_table');
		$this->assertEquals('custom_cache_table', $this->_cache->getCacheTableName());
	}

	public function testCacheTableNameRejectsSql()
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->_cache->setCacheTableName('pradocache; DROP TABLE users');
	}

	public function testAutoCreateCacheTable()
	{
		$this->_cache->setAutoCreateCacheTable(false);
		$this->assertFalse($this->_cache->getAutoCreateCacheTable());

		$this->_cache->setAutoCreateCacheTable(true);
		$this->assertTrue($this->_cache->getAutoCreateCacheTable());

		$this->_cache->setAutoCreateCacheTable('false');
		$this->assertFalse($this->_cache->getAutoCreateCacheTable());

		$this->_cache->setAutoCreateCacheTable('true');
		$this->assertTrue($this->_cache->getAutoCreateCacheTable());
	}

	public function testFlushInterval()
	{
		$this->_cache->setFlushInterval(120);
		$this->assertEquals(120, $this->_cache->getFlushInterval());

		$this->_cache->setFlushInterval('30');
		$this->assertEquals(30, $this->_cache->getFlushInterval());

		$this->_cache->setFlushInterval(0);
		$this->assertEquals(0, $this->_cache->getFlushInterval());
	}

	public function testConnectionString()
	{
		$this->_cache->setConnectionString('sqlite:' . $this->_dbFile);
		$this->assertEquals('sqlite:' . $this->_dbFile, $this->_cache->getConnectionString());
	}

	public function testUsername()
	{
		$this->_cache->setUsername('testuser');
		$this->assertEquals('testuser', $this->_cache->getUsername());
	}

	public function testPassword()
	{
		$this->_cache->setPassword('testpassword');
		$this->assertEquals('testpassword', $this->_cache->getPassword());
	}

	public function testGetDbConnection()
	{
		$this->initCache();

		$db = $this->_cache->getDbConnection();
		$this->assertInstanceOf(TDbConnection::class, $db);
		$this->assertTrue($db->getActive());
	}

	public function testGetHasDbConnection()
	{
		$this->assertFalse($this->_cache->getHasDbConnection());

		$this->initCache();
		$this->_cache->getDbConnection();

		$this->assertTrue($this->_cache->getHasDbConnection());
	}

	public function testConnectionID()
	{
		$this->assertEquals('', $this->_cache->getConnectionID());

		$this->_cache->setConnectionID('db');
		$this->assertEquals('db', $this->_cache->getConnectionID());

		$this->_cache->setConnectionID('');
		$this->assertEquals('', $this->_cache->getConnectionID());
	}

	public function testDeactivateDbConnection()
	{
		$this->initCache();

		$db = $this->_cache->getDbConnection();
		$this->assertTrue($this->_cache->getHasDbConnection());

		$this->_cache->deactivateDbConnection();
		$this->assertFalse($db->getActive());
		$this->assertTrue($this->_cache->getHasDbConnection());

		$this->_cache->deactivateDbConnection(true);
		$this->assertFalse($this->_cache->getHasDbConnection());
	}

	public function testBasicGetSet()
	{
		$this->initCache();

		$key = 'test_key';
		$value = 'test_value';

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testSetWithExpiration()
	{
		$this->initCache();

		$key = 'expire_key';
		$value = 'expire_value';

		$this->_cache->set($key, $value, 2);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);

		sleep(3);
		$result = $this->_cache->get($key);
		$this->assertFalse($result);
	}

	public function testSetNeverExpires()
	{
		$this->initCache();

		$key = 'never_expire_key';
		$value = 'never_expire_value';

		$this->_cache->set($key, $value, 0);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testAddWhenNotExists()
	{
		$this->initCache();

		$key = 'add_key';
		$value = 'add_value';

		$result = $this->_cache->add($key, $value);
		$this->assertTrue($result);

		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testAddWhenExists()
	{
		$this->initCache();

		$key = 'add_exists_key';
		$value1 = 'first_value';
		$value2 = 'second_value';

		$this->_cache->add($key, $value1);
		$result = $this->_cache->add($key, $value2);
		$this->assertFalse($result);

		$result = $this->_cache->get($key);
		$this->assertEquals($value1, $result);
	}

	public function testDelete()
	{
		$this->initCache();

		$key = 'delete_key';
		$value = 'delete_value';

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);

		$this->_cache->delete($key);
		$result = $this->_cache->get($key);
		$this->assertFalse($result);
	}

	public function testFlush()
	{
		$this->initCache();

		$this->_cache->set('key1', 'value1');
		$this->_cache->set('key2', 'value2');
		$this->_cache->set('key3', 'value3');

		$this->assertTrue($this->_cache->flush());

		$this->assertFalse($this->_cache->get('key1'));
		$this->assertFalse($this->_cache->get('key2'));
		$this->assertFalse($this->_cache->get('key3'));
	}

	public function testFlushCacheExpired()
	{
		$this->_cache->setFlushInterval(1);
		$this->initCache();

		$this->_cache->set('expire1', 'value1', 1);
		$this->_cache->set('expire2', 'value2', 5);
		$this->_cache->set('expire3', 'value3', 10);

		sleep(2);

		$this->_cache->flushCacheExpired();

		$this->assertFalse($this->_cache->get('expire1'));
		$this->assertEquals('value2', $this->_cache->get('expire2'));
		$this->assertEquals('value3', $this->_cache->get('expire3'));
	}

	public function testFlushCacheExpiredForce()
	{
		$this->_cache->setFlushInterval(0);
		$this->initCache();

		$this->_cache->set('expire1', 'value1', 1);
		$this->_cache->set('expire2', 'value2', 5);

		sleep(2);

		$this->_cache->flushCacheExpired(true);

		$this->assertFalse($this->_cache->get('expire1'));
		$this->assertEquals('value2', $this->_cache->get('expire2'));
	}

	public function testSetWithArrayValue()
	{
		$this->initCache();

		$key = 'array_key';
		$value = ['a' => 1, 'b' => 2, 'c' => [1, 2, 3]];

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testSetWithObjectValue()
	{
		$this->initCache();

		$key = 'object_key';
		$value = new \stdClass();
		$value->prop1 = 'value1';
		$value->prop2 = 123;

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testSetWithNullValue()
	{
		$this->initCache();

		$key = 'null_key';

		$result = $this->_cache->set($key, null);
		$this->assertTrue($result);

		$result = $this->_cache->get($key);
		$this->assertFalse($result);
	}

	public function testEmptyValueWithExpire()
	{
		$this->initCache();

		$key = 'empty_key';

		$result = $this->_cache->set($key, '', 0);
		$this->assertTrue($result);

		$result = $this->_cache->get($key);
		$this->assertFalse($result);
	}

	public function testArrayAccessOffsetExists()
	{
		$this->initCache();

		$key = 'offset_exists_key';
		$value = 'offset_exists_value';

		$this->_cache->set($key, $value);
		$this->assertTrue(isset($this->_cache[$key]));

		$this->_cache->delete($key);
		$this->assertFalse(isset($this->_cache[$key]));
	}

	public function testArrayAccessOffsetGet()
	{
		$this->initCache();

		$key = 'offset_get_key';
		$value = 'offset_get_value';

		$this->_cache->set($key, $value);
		$this->assertEquals($value, $this->_cache[$key]);
	}

	public function testArrayAccessOffsetSet()
	{
		$this->initCache();

		$key = 'offset_set_key';
		$value = 'offset_set_value';

		$this->_cache[$key] = $value;
		$this->assertEquals($value, $this->_cache->get($key));
	}

	public function testArrayAccessOffsetUnset()
	{
		$this->initCache();

		$key = 'offset_unset_key';
		$value = 'offset_unset_value';

		$this->_cache->set($key, $value);
		unset($this->_cache[$key]);
		$this->assertFalse($this->_cache->get($key));
	}

	public function testKeyPrefix()
	{
		$this->initCache();

		$prefix = 'test_prefix_';
		$this->_cache->setKeyPrefix($prefix);
		$this->assertEquals($prefix, $this->_cache->getKeyPrefix());

		$key = 'prefixed_key';
		$value = 'prefixed_value';

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testPrimaryCache()
	{
		$this->_cache->setPrimaryCache(true);
		$this->assertTrue($this->_cache->getPrimaryCache());

		$this->_cache->setPrimaryCache(false);
		$this->assertFalse($this->_cache->getPrimaryCache());

		$this->_cache->setPrimaryCache(true);
		$this->assertTrue($this->_cache->getPrimaryCache());
	}

	public function testMultipleConnectionsSameKey()
	{
		$this->initCache();

		$key = 'shared_key';
		$value1 = 'cache1_value';
		$value2 = 'cache2_value';

		$cache2 = new TDbCache();
		$cache2->setPrimaryCache(false);
		$this->_dbFiles[] = $this->_dbFile;
		$cache2->setConnectionString('sqlite:' . $this->_dbFile);
		$cache2->init(null);

		$this->_cache->set($key, $value1);

		$result = $cache2->get($key);
		$this->assertEquals($value1, $result);

		$cache2->set($key, $value2);

		$result = $this->_cache->get($key);
		$this->assertEquals($value2, $result);

		$cache2->deactivateDbConnection(true);
		$cache2 = null;
	}

	public function testCacheTableAutoCreationDisabled()
	{
		$disabledDbFile = $this->_dbDir . '/test_disabled.db';

		$this->_dbFiles[] = $disabledDbFile;
		$this->_cache->setConnectionString('sqlite:' . $disabledDbFile);
		$this->_cache->setAutoCreateCacheTable(false);
		$this->_cache->init(null);

		$key = 'no_auto_create_key';
		$value = 'no_auto_create_value';

		// Without the table, set() fails and returns false on every driver.
		$this->assertFalse($this->_cache->set($key, $value));
	}

	public function testCustomCacheTableName()
	{
		$customTable = 'my_custom_cache';

		$this->_dbFiles[] = $this->_dbFile;
		$this->_cache->setConnectionString('sqlite:' . $this->_dbFile);
		$this->_cache->setCacheTableName($customTable);
		$this->_cache->setAutoCreateCacheTable(true);
		$this->_cache->init(null);

		$key = 'custom_table_key';
		$value = 'custom_table_value';

		$result = $this->_cache->set($key, $value);
		$this->assertTrue($result);

		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testTwoCacheTablesInOneDatabase()
	{
		$this->initCache();
		$this->assertTrue($this->_cache->set('key', 'first'));

		$second = new TDbCache();
		$second->setPrimaryCache(false);
		$second->setConnectionString('sqlite:' . $this->_dbFile);
		$second->setCacheTableName('pradocache_second');
		$second->init(null);
		try {
			$this->assertTrue($second->set('key', 'second'));
			$this->assertSame('second', $second->get('key'));
			$this->assertSame('first', $this->_cache->get('key'));
			$this->assertSame('IX_pradocache_second_expire', PradoUnit::invoke($second, 'getExpireIndexName'));
		} finally {
			$second->deactivateDbConnection(true);
		}
	}

	public function testExpireIndexNameReplacesNonWordCharacters()
	{
		$this->_cache->setCacheTableName('main."my cache"');
		$this->assertSame('IX_main_my_cache__expire', PradoUnit::invoke($this->_cache, 'getExpireIndexName'));
	}

	public function testSqliteDatabaseName()
	{
		$dbName = PradoUnit::invoke($this->_cache, 'getSqliteDatabaseName');
		$this->assertEquals('sqlite3.cache', $dbName);
	}

	public function testReplaceIntoBehavior()
	{
		$this->initCache();

		$key = 'replace_key';

		$this->_cache->set($key, 'first');
		$this->assertEquals('first', $this->_cache->get($key));

		$this->_cache->set($key, 'second');
		$this->assertEquals('second', $this->_cache->get($key));
	}

	public function testDestructor()
	{
		$this->initCache();
		$this->_cache->set('destruct_key', 'destruct_value');

		$db = $this->_cache->getDbConnection();
		$this->assertTrue($db->getActive());

		$dbFileExists = file_exists($this->_dbFile);

		unset($this->_cache);
		$this->_cache = null;

		$this->assertTrue($dbFileExists);
	}

	public function testCacheInitializeWithForce()
	{
		$this->initCache();

		$this->_cache->set('force_key', 'force_value');

		PradoUnit::setProp($this->_cache, '_cacheInitialized', false);

		PradoUnit::invoke($this->_cache, 'initializeCache', true);

		$this->assertEquals('force_value', $this->_cache->get('force_key'));
	}

	public function testEmptyStringKey()
	{
		$this->initCache();

		$key = '';
		$value = 'empty_key_value';

		$result = $this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testSerializedValueBindsKey()
	{
		$this->initCache();

		$key = "quote'key";
		$this->assertTrue(PradoUnit::invoke($this->_cache, 'setSerializedValue', $key, 'stored', 0));
		$this->assertSame('stored', PradoUnit::invoke($this->_cache, 'getSerializedValue', $key));

		$this->assertTrue(PradoUnit::invoke($this->_cache, 'setSerializedValue', 'other', 'secret', 0));
		$this->assertFalse(PradoUnit::invoke($this->_cache, 'getSerializedValue', "x' OR itemkey='other"));
	}

	public function testSpecialCharactersInValue()
	{
		$this->initCache();

		$key = 'special_key';
		$value = "Special chars: '\"\\\n\t\r\0" . chr(0) . " and unicode: \xC2\xA9\xE2\x88\x82\xC2\xA3";

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testVeryLongValue()
	{
		$this->initCache();

		$key = 'long_key';
		$value = str_repeat('A very long string. ', 10000);

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testDoFlushCacheExpired()
	{
		$this->_cache->setFlushInterval(1);
		$this->initCache();

		$this->_cache->set('do_expire1', 'value1', 1);
		$this->_cache->set('do_expire2', 'value2', 10);

		sleep(2);

		$this->_cache->doFlushCacheExpired();

		$this->assertFalse($this->_cache->get('do_expire1'));
		$this->assertEquals('value2', $this->_cache->get('do_expire2'));
	}

	public function testDoInitializeCache()
	{
		$this->initCache();

		$key = 'init_key';
		$value = 'init_value';

		PradoUnit::setProp($this->_cache, '_cacheInitialized', false);

		$this->_cache->doInitializeCache();

		$this->_cache->set($key, $value);
		$this->assertEquals($value, $this->_cache->get($key));
	}

	public function testFxGetCronTaskInfos()
	{
		$this->initCache();

		$cronInfos = $this->_cache->fxGetCronTaskInfos($this->_cache, null);

		$this->assertInstanceOf(\Prado\Util\Cron\TCronTaskInfo::class, $cronInfos);
		$this->assertEquals('dbcacheflushexpired', $cronInfos->getName());
	}

	public function testGetTraitDbConnection()
	{
		$this->initCache();

		$db = PradoUnit::invoke($this->_cache, 'getTraitDbConnection');
		$this->assertInstanceOf(TDbConnection::class, $db);
		$this->assertTrue($db->getActive());
	}

	public function testConnectionWithUsernamePassword()
	{
		$dbFileWithCreds = $this->_dbDir . '/test_creds.db';
		
		$this->_dbFiles[] = $dbFileWithCreds;

		$this->_cache->setConnectionString('sqlite:' . $dbFileWithCreds);
		$this->_cache->setUsername('testuser');
		$this->_cache->setPassword('testpassword');
		$this->_cache->init(null);

		$key = 'cred_key';
		$value = 'cred_value';

		$this->_cache->set($key, $value);
		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);
	}

	public function testVeryShortExpiration()
	{
		$this->initCache();

		$key = 'short_expire';
		$value = 'short_expire_value';

		$this->_cache->set($key, $value, 1);

		$result = $this->_cache->get($key);
		$this->assertEquals($value, $result);

		sleep(2);

		$result = $this->_cache->get($key);
		$this->assertFalse($result);
	}

	public function testUpdateExistingKeyViaAdd()
	{
		$this->initCache();

		$key = 'update_add_key';

		$this->_cache->add($key, 'initial');
		$result = $this->_cache->get($key);
		$this->assertEquals('initial', $result);

		$this->_cache->delete($key);
		$result = $this->_cache->get($key);
		$this->assertFalse($result);

		$this->_cache->add($key, 'after_delete');
		$result = $this->_cache->get($key);
		$this->assertEquals('after_delete', $result);
	}

	/**
	 * Replaces the cache under test with an initialized {@see TDbCacheTestCache} on the SQLite file.
	 */
	private function initTestCache(bool $autoCreate = true, bool $odbc = false): TDbCacheTestCache
	{
		$this->_cache = new TDbCacheTestCache();
		$this->_cache->setPrimaryCache(false);
		$this->_cache->odbc = $odbc;
		$this->_cache->setAutoCreateCacheTable($autoCreate);
		$this->initCache();
		return $this->_cache;
	}

	/**
	 * Creates an uninitialized cache module on a second SQLite file, with the same table name.
	 */
	private function newOtherDatabaseCache(): TDbCacheTestCache
	{
		$file = $this->_dbDir . '/test_cache_other.db';
		$this->_dbFiles[] = $file;
		$other = new TDbCacheTestCache();
		$other->setPrimaryCache(false);
		$other->setConnectionString('sqlite:' . $file);
		$other->init(null);
		return $other;
	}

	public function testATableInAnotherDatabaseIsCreatedForItsOwnCache(): void
	{
		$cache = $this->initTestCache();
		$cache->pubInitializeCache();
		$other = $this->newOtherDatabaseCache();
		try {
			$other->pubInitializeCache();
			// The first database's "created" state does not stand for the second database.
			$this->assertEquals(0, $other->getDbConnection()->createCommand('SELECT COUNT(*) FROM pradocache')->queryScalar());
		} finally {
			$other->deactivateDbConnection(true);
		}
	}

	public function testEachDatabaseFlushesExpiredItemsOnItsOwnSchedule(): void
	{
		$cache = $this->initTestCache();
		$other = $this->newOtherDatabaseCache();
		try {
			$other->fakeNow = $cache->fakeNow = 1_000_000;
			$other->set('expired', 'v', 10);
			$cache->fakeNow = $other->fakeNow = 1_000_100;
			$cache->flushCacheExpired();
			// The first database's flush does not delay the second database's.
			$other->flushCacheExpired();
			$this->assertEquals(0, $other->getDbConnection()->createCommand('SELECT COUNT(*) FROM pradocache')->queryScalar());
		} finally {
			$other->deactivateDbConnection(true);
		}
	}

	public function testTableStateKeyNamesTheConnectionWithoutItsString(): void
	{
		$byId = new TDbCacheTestCache();
		$byId->setConnectionID('db');
		$byDsn = new TDbCacheTestCache();
		$byDsn->setConnectionString('mysql:host=localhost;password=secret');
		$byDefault = new TDbCacheTestCache();
		$keys = [];
		foreach ([$byId, $byDsn, $byDefault] as $cache) {
			$keys[] = $key = PradoUnit::invoke($cache, 'getTableStateKey', 'created');
			$this->assertMatchesRegularExpression('/^TDbCache:[0-9a-f]{40}:pradocache:created$/', $key);
		}
		$this->assertCount(3, array_unique($keys));
		$this->assertStringNotContainsString('secret', $keys[1]);
	}

	private function dropCacheTable(): void
	{
		$this->_cache->getDbConnection()->createCommand('DROP TABLE ' . $this->_cache->getCacheTableName())->execute();
	}

	public function testInitThrowsWhenUnavailable(): void
	{
		TDbCacheTestCache::$available = false;
		$cache = new TDbCacheTestCache();
		$cache->setPrimaryCache(false);
		try {
			$cache->init(null);
			$this->fail('init() did not throw while unavailable.');
		} catch (TConfigurationException $e) {
			$this->assertSame('dbcache_unavailable', $e->getErrorCode());
		}
		$this->assertTrue(TDbCache::getIsAvailable());
	}

	public function testInitializeCacheRunsOnceUnlessForced(): void
	{
		$cache = $this->initTestCache();
		$cache->pubInitializeCache();
		$this->assertTrue($cache->pubGetIsCacheInitialized());
		$this->dropCacheTable();
		$count = 'SELECT COUNT(*) FROM pradocache';
		$cache->pubInitializeCache();
		// Already initialized: the dropped table is not checked for or created again.
		try {
			$cache->getDbConnection()->createCommand($count)->queryScalar();
			$this->fail('The dropped table was created again.');
		} catch (\Prado\Exceptions\TDbException $e) {
		}
		$cache->pubInitializeCache(true);
		$this->assertEquals(0, $cache->getDbConnection()->createCommand($count)->queryScalar());
	}

	public function testInitWithoutAnApplicationAttachesNoHandlers(): void
	{
		$cache = new TDbCacheTestCache();
		$cache->setPrimaryCache(false);
		$cache->setConnectionString('sqlite:' . $this->_dbFile);
		PradoUnit::setStaticProp(Prado::class, '_application', null);
		try {
			$cache->init(null);
		} finally {
			PradoUnit::setStaticProp(Prado::class, '_application', $this->_app);
		}
		$this->assertTrue($cache->getIsInitialized());
		$this->assertFalse($this->_app->getEventHandlers('OnSaveState')->contains([$cache, 'doFlushCacheExpired']));
	}

	/**
	 * @dataProvider credentialProvider
	 */
	public function testCustomConnectionTakesOnlyTheGivenCredentials(string $username, string $password): void
	{
		$cache = new TDbCacheTestCache();
		$cache->setConnectionString('sqlite:' . $this->_dbFile);
		$cache->setUsername($username);
		$cache->setPassword($password);
		$db = $cache->pubGetCustomDbConnection();
		$this->assertSame($username, $db->getUsername());
		$this->assertSame($password, $db->getPassword());
	}

	public static function credentialProvider(): array
	{
		return ['username only' => ['user', ''], 'password only' => ['', 'secret']];
	}

	public function testAnAddWithAnExpiryInitializesTheCache(): void
	{
		$cache = $this->initTestCache();
		$cache->fakeNow = 1_000_000;
		$this->assertFalse($cache->pubGetIsCacheInitialized());
		$this->assertTrue($cache->add('k', 'v', 30));
		$this->assertTrue($cache->pubGetIsCacheInitialized());
		$expire = $cache->getDbConnection()->createCommand('SELECT expire FROM pradocache')->queryScalar();
		$this->assertEquals(1_000_030, $expire);
	}

	public function testWithoutAConnectionStringThereIsNoCustomConnection(): void
	{
		$cache = new TDbCacheTestCache();
		$this->assertNull($cache->pubGetCustomDbConnection());
	}

	public function testFlushCacheExpiredInitializesTheCache(): void
	{
		$cache = $this->initTestCache();
		$this->assertFalse($cache->pubGetIsCacheInitialized());
		$cache->flushCacheExpired(true);
		$this->assertTrue($cache->pubGetIsCacheInitialized());
	}

	public function testFlushCacheExpiredWithZeroIntervalSkipsWhenNotForced(): void
	{
		$cache = $this->initTestCache();
		$cache->setFlushInterval(0);
		$cache->fakeNow = 1_000_000;
		$cache->set('exp', 'v', 10);
		$cache->fakeNow = 1_000_011;
		$cache->flushCacheExpired(false);
		$count = $cache->getDbConnection()->createCommand('SELECT COUNT(*) FROM pradocache')->queryScalar();
		$this->assertEquals(1, $count);
		$cache->flushCacheExpired(true);
		$count = $cache->getDbConnection()->createCommand('SELECT COUNT(*) FROM pradocache')->queryScalar();
		$this->assertEquals(0, $count);
	}

	/**
	 * @dataProvider droppedTableProvider
	 */
	public function testADroppedTableIsCreatedAgain(string $operation, mixed $expected): void
	{
		$cache = $this->initTestCache();
		$this->assertTrue($cache->set('k', 'v'));
		$this->dropCacheTable();
		$this->assertSame($expected, match ($operation) {
			'get' => $cache->get('k'),
			'set' => $cache->set('k', 'w'),
			'add' => $cache->add('k', 'w'),
			'delete' => $cache->delete('k'),
			'flush' => $cache->flush(),
		});
		$this->assertTrue($cache->set('after', 'x'));
		$this->assertSame('x', $cache->get('after'));
	}

	public static function droppedTableProvider(): array
	{
		return [
			'get'    => ['get', false],
			'set'    => ['set', true],
			'add'    => ['add', true],
			'delete' => ['delete', true],
			'flush'  => ['flush', true],
		];
	}

	public function testWithoutAutoCreateAddToAMissingTableFails(): void
	{
		$this->assertFalse($this->initTestCache(false)->add('k', 'v'));
	}

	public function testWithoutAutoCreateFlushOfAMissingTableFails(): void
	{
		$this->assertFalse($this->initTestCache(false)->flush());
	}

	public function testADriverWithoutAnUpsertReplacesInATransaction(): void
	{
		$cache = $this->initTestCache(true, true);
		$this->assertSame('odbc', $cache->getDbConnection()->getDriverName());
		$this->assertTrue($cache->set('k', 'first'));
		$this->assertTrue($cache->set('k', 'second', 60));
		$this->assertSame('second', $cache->get('k'));
		$this->assertNull($cache->getDbConnection()->getCurrentTransaction());
		$count = $cache->getDbConnection()->createCommand('SELECT COUNT(*) FROM pradocache')->queryScalar();
		$this->assertEquals(1, $count);
	}

	public function testADriverWithoutAnUpsertJoinsTheCurrentTransaction(): void
	{
		$cache = $this->initTestCache(true, true);
		$cache->set('k', 'first');
		$transaction = $cache->getDbConnection()->beginTransaction();
		$this->assertTrue($cache->set('k', 'second'));
		$this->assertSame($transaction, $cache->getDbConnection()->getCurrentTransaction());
		$transaction->rollback();
		$this->assertSame('first', $cache->get('k'));
	}

	/**
	 * Initializes a cache on a database server, in a table named for this process.
	 * @param string $setup the PradoUnit connection setup method.
	 * @param string $dsn the connection string of the cache.
	 * @return ?string the table name; null when the server is unavailable.
	 */
	private function initServerCache(string $setup, string $dsn): ?string
	{
		$conn = PradoUnit::$setup('prado_unitest');
		if (is_array($conn)) {
			PradoUnit::failFirstThenSkip($this, $conn[0], null, $conn[1]);
			return null;
		} elseif ($conn instanceof \Exception) {
			throw $conn;
		}
		$conn->setActive(false);
		$cred = getenv('SCRUTINIZER') ? 'scrutinizer' : 'prado_unitest';
		$table = 'pradocache_test_' . getmypid();
		$this->_cache->setConnectionString($dsn);
		$this->_cache->setUsername($cred);
		$this->_cache->setPassword($cred);
		$this->_cache->setCacheTableName($table);
		$this->_cache->init(null);
		return $table;
	}

	/**
	 * Drops the per-process cache table of a database server test.
	 */
	private function dropServerCacheTable(string $table): void
	{
		$this->_cache->getDbConnection()->createCommand("DROP TABLE IF EXISTS {$table}")->execute();
		$this->_cache->deactivateDbConnection(true);
		$this->_cache = null;
	}

	public static function serverProvider(): array
	{
		return [
			'mysql' => ['setupMysqlConnection', 'mysql:host=localhost;dbname=prado_unitest'],
			'pgsql' => ['setupPgsqlConnection', 'pgsql:host=localhost;dbname=prado_unitest'],
		];
	}

	/**
	 * @dataProvider serverProvider
	 */
	public function testSetUpsertsOnTheServer(string $setup, string $dsn): void
	{
		if (($table = $this->initServerCache($setup, $dsn)) === null) {
			return;
		}
		try {
			$this->assertTrue($this->_cache->set('upsert', 'first'));
			$this->assertTrue($this->_cache->set('upsert', 'second', 60));
			$this->assertSame('second', $this->_cache->get('upsert'));
			$count = $this->_cache->getDbConnection()->createCommand("SELECT COUNT(*) FROM {$table}")->queryScalar();
			$this->assertEquals(1, $count);
		} finally {
			$this->dropServerCacheTable($table);
		}
	}

	public function testFirebirdQuotesTheValueColumn()
	{
		$this->_cache->setCacheTableName('fbcache');
		$this->assertSame('"VALUE"', PradoUnit::invoke($this->_cache, 'getValueColumn', 'firebird'));
		$this->assertSame('value', PradoUnit::invoke($this->_cache, 'getValueColumn', 'sqlite'));
		$this->assertSame(
			'UPDATE OR INSERT INTO fbcache (itemkey, "VALUE", expire) VALUES (:key, :value, 60) MATCHING (itemkey)',
			PradoUnit::invoke($this->_cache, 'getUpsertSql', 'firebird', 60)
		);
		$this->assertSame(
			'INSERT INTO fbcache (itemkey,"VALUE",expire) VALUES(:key,:value,0)',
			PradoUnit::invoke($this->_cache, 'getInsertSql', 'firebird', 0)
		);
	}

	/**
	 * @dataProvider expireColumnUpgradeSqlProvider
	 */
	public function testExpireColumnUpgradeSqlForDriver(string $driver, array $expected): void
	{
		$this->_cache->setCacheTableName('pc');
		$this->assertSame($expected, PradoUnit::invoke($this->_cache, 'getExpireColumnUpgradeSql', $driver));
	}

	public static function expireColumnUpgradeSqlProvider(): array
	{
		$sqlsrv = ['DROP INDEX IX_pc_expire ON pc', 'ALTER TABLE pc ALTER COLUMN expire BIGINT', 'CREATE INDEX IX_pc_expire ON pc (expire)'];
		return [
			'mysql' => ['mysql', ['ALTER TABLE pc MODIFY expire BIGINT']],
			'pgsql' => ['pgsql', ['ALTER TABLE pc ALTER COLUMN expire TYPE BIGINT']],
			'firebird' => ['firebird', ['ALTER TABLE pc ALTER COLUMN expire TYPE BIGINT']],
			'sqlsrv' => ['sqlsrv', $sqlsrv],
			'dblib' => ['dblib', $sqlsrv],
			'ibm' => ['ibm', ['ALTER TABLE pc ALTER COLUMN expire SET DATA TYPE BIGINT', "CALL SYSPROC.ADMIN_CMD('REORG TABLE pc')"]],
		];
	}

	/**
	 * @return TDbCacheTestExpireCache a cache on a SQLite table created as in 4.3, with `expire INTEGER`.
	 */
	private function expireCache(bool $create = true): TDbCacheTestExpireCache
	{
		if ($create) {
			$pdo = new \PDO('sqlite:' . $this->_dbFile);
			$pdo->exec('CREATE TABLE pradocache (itemkey CHAR(128) NOT NULL PRIMARY KEY, value BLOB, expire INTEGER)');
			$pdo = null;
		}
		$this->_cache = new TDbCacheTestExpireCache();
		$this->_cache->setPrimaryCache(false);
		$this->_cache->setConnectionString('sqlite:' . $this->_dbFile);
		$this->_cache->setCacheTableName('pradocache');
		Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbCache::class);
		return $this->_cache;
	}

	private function expireWarnings(): array
	{
		return array_column(Prado::getLogger()->deleteLogs(TLogger::WARNING, TDbCache::class), 0);
	}

	public function testASqliteExpireColumnIsNot32Bit(): void
	{
		$cache = $this->expireCache();
		$cache->init(null);
		$cache->flushCacheExpired(true);
		$this->assertSame(1, $cache->checks);
		$this->assertSame([], $this->expireWarnings());
		$this->assertFalse(PradoUnit::invoke($cache, 'getIsExpireColumn32Bit'));
	}

	public function testThe32BitExpireColumnIsLoggedAndChangedOnce(): void
	{
		$cache = $this->expireCache();
		$cache->is32Bit = true;
		$cache->upgradeSql = ['CREATE TABLE expire_upgraded (x INTEGER)'];
		$cache->setAutoUpgradeCacheTable('true');
		$cache->init(null);
		$cache->flushCacheExpired(true);
		$warnings = $this->expireWarnings();
		$this->assertCount(1, $warnings);
		$this->assertStringContainsString("Cache table 'pradocache' stores expire as a 32-bit integer; it is changed to BIGINT.", $warnings[0]);
		$this->assertSame('0', (string) $cache->getDbConnection()->createCommand('SELECT COUNT(*) FROM expire_upgraded')->queryScalar());

		$cache->flushCacheExpired(true);
		$this->assertSame(1, $cache->checks);
		$this->assertSame([], $this->expireWarnings());
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
	}

	public function testByDefaultThe32BitExpireColumnIsOnlyLoggedOnce(): void
	{
		$cache = $this->expireCache();
		$cache->is32Bit = true;
		$cache->upgradeSql = ['CREATE TABLE expire_upgraded (x INTEGER)'];
		$cache->init(null);
		$cache->flushCacheExpired(true);
		$warnings = $this->expireWarnings();
		$this->assertCount(1, $warnings);
		$this->assertStringContainsString('an item expiring after 2038-01-19 is not stored. Set AutoUpgradeCacheTable to true, or change the column to BIGINT.', $warnings[0]);
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$this->assertSame(1, $cache->checks);
		$this->assertSame([], $this->expireWarnings());
		$this->assertSame(0, (int) $cache->getDbConnection()->createCommand("SELECT COUNT(*) FROM sqlite_master WHERE name='expire_upgraded'")->queryScalar());
	}

	public function testALoggedTableIsChangedOnceAutoUpgradeIsTrue(): void
	{
		$cache = $this->expireCache();
		$cache->is32Bit = true;
		$cache->init(null);
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$cache->deactivateDbConnection(true);
		$this->expireWarnings();

		$cache = $this->expireCache(false);
		$cache->is32Bit = true;
		$cache->upgradeSql = ['CREATE TABLE expire_upgraded (x INTEGER)'];
		$cache->setAutoUpgradeCacheTable(true);
		$cache->init(null);
		$this->assertTrue(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$this->assertStringContainsString('it is changed to BIGINT.', $this->expireWarnings()[0]);
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$this->assertSame(1, $cache->checks);
	}

	public function testAFailedExpireColumnCheckIsLoggedOnce(): void
	{
		$cache = $this->expireCache();
		$cache->checkError = new \RuntimeException('no metadata');
		$cache->init(null);
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$warnings = $this->expireWarnings();
		$this->assertCount(1, $warnings);
		$this->assertStringContainsString("Cache table 'pradocache': the expire column could not be checked or changed: no metadata", $warnings[0]);
		$this->assertFalse(PradoUnit::invoke($cache, 'ensureExpireColumn'));
		$this->assertSame(1, $cache->checks);
	}

	public function testATableTheCacheCreatesIsNotChecked(): void
	{
		$this->_cache = new TDbCacheTestExpireCache();
		$this->_cache->setPrimaryCache(false);
		$this->_cache->is32Bit = true;
		$this->initCache();
		$this->_cache->set('key', 'value');
		$this->_cache->flushCacheExpired(true);
		$this->assertSame(0, $this->_cache->checks);
	}

	public function testExpireColumnIsBigintExceptOnOracle()
	{
		foreach (['sqlite', 'mysql', 'pgsql', 'sqlsrv', 'dblib', 'ibm', 'firebird'] as $driver) {
			$this->assertSame('BIGINT', PradoUnit::invoke($this->_cache, 'getColumnTypes', $driver)[2], $driver);
		}
		$this->assertSame('INTEGER', PradoUnit::invoke($this->_cache, 'getColumnTypes', 'oci')[2]);
	}

	/**
	 * @dataProvider frozenSetterProvider
	 */
	public function testConfigPropertiesCannotChangeAfterInit($setter, $value)
	{
		$this->_cache->init(null);
		$this->expectException(\Prado\Exceptions\TInvalidOperationException::class);
		$this->_cache->$setter($value);
	}

	public static function frozenSetterProvider(): array
	{
		return [
			'ConnectionString'     => ['setConnectionString', 'sqlite::memory:'],
			'Username'             => ['setUsername', 'user'],
			'Password'             => ['setPassword', 'pw'],
			'CacheTableName'       => ['setCacheTableName', 'othertable'],
			'AutoCreateCacheTable' => ['setAutoCreateCacheTable', false],
			'AutoUpgradeCacheTable' => ['setAutoUpgradeCacheTable', true],
		];
	}
}
