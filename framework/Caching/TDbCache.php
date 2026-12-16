<?php

/**
 * TDbCache class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Caching;

use Prado\Prado;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\Data\TDbDriver;
use Prado\Data\TDbPropertiesTrait;
use Prado\Exceptions\TConfigurationException;
use Prado\TPropertyValue;
use Prado\Util\Cron\TCronTaskInfo;

/**
 * TDbCache class
 *
 * TDbCache implements a cache application module by storing cached data in a database.
 *
 * TDbCache relies on {@see http://www.php.net/manual/en/ref.pdo.php PDO} to retrieve
 * data from databases. In order to use TDbCache, you need to enable the PDO extension
 * as well as the corresponding PDO DB driver. For example, to use SQLite database
 * to store cached data, you need both php_pdo and php_pdo_sqlite extensions.
 *
 * By default, TDbCache creates and uses an SQLite database under the application
 * runtime directory. You may change this default setting by specifying the following
 * properties:
 * - {@see \Prado\Caching\TDbCache::setConnectionID() ConnectionID} or
 * - {@see \Prado\Caching\TDbCache::setConnectionString() ConnectionString}, {@see \Prado\Caching\TDbCache::setUsername() Username} and {@see \Prado\Caching\TDbCache::setPassword() Pasword}.
 *
 * The cached data is stored in a table in the specified database.
 * By default, the name of the table is called 'pradocache'. If the table does not
 * exist in the database, it will be automatically created with the following structure:
 * ```sql
 * CREATE TABLE pradocache (itemkey CHAR(128), value BLOB, expire INT)
 * CREATE INDEX IX_itemkey ON pradocache (itemkey)
 * CREATE INDEX IX_pradocache_expire ON pradocache (expire)
 * ```
 *
 * Note, some DBMS might not support BLOB type. In this case, replace 'BLOB' with a suitable
 * binary data type (e.g. LONGBLOB in MySQL, BYTEA in PostgreSQL.)
 *
 * Important: Make sure that the indices are non-unique!
 * The `expire` index of an automatically created table is named after the table.
 *
 * If you want to change the cache table name, or if you want to create the table by yourself,
 * you may set {@see \Prado\Caching\TDbCache::setCacheTableName() CacheTableName} and {@see \Prado\Caching\TDbCache::setAutoCreateCacheTable() AutoCreateCacheTableName} properties.
 *
 * {@see \Prado\Caching\TDbCache::setFlushInterval() FlushInterval} control how often expired items will be removed from cache.
 * If you prefer to remove expired items manualy e.g. via cronjob you can disable automatic deletion by setting FlushInterval to '0'.
 *
 * The following basic cache operations are implemented:
 * - {@see self::get()} : retrieve the value with a key (if any) from cache
 * - {@see \Prado\Caching\TDbCache::set()} : store the value with a key into cache
 * - {@see \Prado\Caching\TDbCache::add()} : store the value only if cache does not have this key
 * - {@see \Prado\Caching\TDbCache::delete()} : delete the value with the specified key from cache
 * - {@see \Prado\Caching\TDbCache::flush()} : delete all values from cache
 *
 * Each value is associated with an expiration time. The {@see \Prado\Caching\TDbCache::get()} operation
 * ensures that any expired value will not be returned. The expiration time by
 * the number of seconds. A expiration time 0 represents never expire.
 *
 * By definition, cache does not ensure the existence of a value
 * even if it never expires. Cache is not meant to be an persistent storage.
 *
 * Do not use the same database file for multiple applications using TDbCache.
 * Also note, cache is shared by all user sessions of an application.
 *
 * Some usage examples of TDbCache are as follows,
 * ```php
 * $cache=new TDbCache;  // TDbCache may also be loaded as a Prado application module
 * $cache->init(null);
 * $cache->add('object',$object);
 * $object2=$cache->get('object');
 * ```
 *
 * If loaded, TDbCache will register itself with {@see \Prado\TApplication} as the
 * cache module. It can be accessed via {@see \Prado\TApplication::getCache()}.
 *
 * TDbCache may be configured in application configuration file as follows
 * ```xml
 * <modules>
 *     <module id="cache" class="Prado\Caching\TDbCache" ConnectionID="db" />
 * </modules>
 * ```
 *
 * PHP configuration style:
 * ```php
 * return [
 *     'modules' => [
 *         'cache' => [
 *             'class' => 'Prado\Caching\TDbCache',
 *             'properties' => ['ConnectionID' => 'db'],
 *         ],
 *     ],
 * ];
 * ```
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.1.0
 */
class TDbCache extends TCache implements \Prado\Util\IDbModule
{
	use TDbPropertiesTrait {
		getDbConnection as getTraitDbConnection;
	}

	/**
	 * @var string name of the DB cache table
	 */
	private $_cacheTable = 'pradocache';
	/**
	 * @var int Interval expired items will be removed from cache
	 */
	private $_flushInterval = 60;
	/**
	 * @var bool
	 */
	private $_cacheInitialized = false;
	/**
	 * @var bool
	 */
	private $_createCheck = false;
	/**
	 * @var bool whether the cache DB table should be created automatically
	 */
	private $_autoCreate = true;
	private $_username = '';
	private $_password = '';
	private $_connectionString = '';

	/**
	 * Initializes this module.
	 * This method is required by the IModule interface.
	 * attach {@see \Prado\Caching\TDbCache::doInitializeCache()} to TApplication.OnLoadStateComplete event
	 * attach {@see \Prado\Caching\TDbCache::doFlushCacheExpired()} to TApplication.OnSaveState event
	 * @param \Prado\Xml\TXmlElement $config configuration for this module, can be null
	 */
	public function init($config)
	{
		$this->getApplication()->attachEventHandler('OnLoadStateComplete', [$this, 'doInitializeCache']);
		$this->getApplication()->attachEventHandler('OnSaveState', [$this, 'doFlushCacheExpired']);
		parent::init($config);
	}

	/**
	 * Event listener for TApplication.OnSaveState
	 * @since 3.1.5
	 * @see flushCacheExpired
	 */
	public function doFlushCacheExpired()
	{
		$this->flushCacheExpired(false);
	}

	/**
	 * Event listener for TApplication.OnLoadStateComplete
	 *
	 * @since 3.1.5
	 * @see initializeCache
	 */
	public function doInitializeCache()
	{
		$this->initializeCache();
	}

	/**
	 * Initialize TDbCache
	 *
	 * If {@see \Prado\Caching\TDbCache::setAutoCreateCacheTable() AutoCreateCacheTableName} is 'true' check existence of cache table
	 * and create table if does not exist.
	 *
	 * @param bool $force Force override global state check
	 * @throws TConfigurationException if any error happens during creating database or cache table.
	 * @since 3.1.5
	 */
	protected function initializeCache($force = false)
	{
		if ($this->_cacheInitialized && !$force) {
			return;
		}
		$db = $this->getDbConnection();
		$key = $this->getTableStateKey('created');
		try {
			if ($force) {
				$this->_createCheck = false;
			} else {
				$this->_createCheck = $this->getApplication()->getGlobalState($key, 0);
			}

			if ($this->_autoCreate && !$this->_createCheck) {
				Prado::trace(($force ? 'Force initializing: ' : 'Initializing: ') . $this->getConnectionID() . ', ' . $this->_cacheTable, TDbCache::class);

				$sql = 'SELECT 1 FROM ' . $this->_cacheTable . ' WHERE 0=1';
				$db->createCommand($sql)->queryScalar();

				$this->_createCheck = true;
				$this->getApplication()->setGlobalState($key, time());
			}
		} catch (\Exception $e) {
			// DB table not exists
			if ($this->_autoCreate) {
				Prado::trace('Autocreate: ' . $this->_cacheTable, TDbCache::class);

				$driver = $db->getDriverName();
				if ($driver === TDbDriver::DRIVER_MYSQL) {
					$blob = 'LONGBLOB';
				} elseif ($driver === TDbDriver::DRIVER_PGSQL) {
					$blob = 'BYTEA';
				} else {
					$blob = 'BLOB';
				}

				$sql = 'CREATE TABLE ' . $this->_cacheTable . " (itemkey CHAR(128) PRIMARY KEY, value $blob, expire INTEGER)";
				$db->createCommand($sql)->execute();

				$sql = 'CREATE INDEX ' . $this->getExpireIndexName() . ' ON ' . $this->_cacheTable . ' (expire)';
				$db->createCommand($sql)->execute();

				$this->_createCheck = true;
				$this->getApplication()->setGlobalState($key, time());
			} else {
				throw new TConfigurationException('db_cachetable_inexistent', $this->_cacheTable);
			}
		}
		$this->_cacheInitialized = true;
	}

	/**
	 * Returns the name of the index on the `expire` column, derived from the table name.
	 * SQLite and PostgreSQL scope index names to the schema, so each cache table has its own.
	 * @return string `IX_`, the table name with each run of non-word characters as `_`, and `_expire`.
	 * @since 4.3.3
	 */
	protected function getExpireIndexName(): string
	{
		return 'IX_' . preg_replace('/\W+/', '_', $this->getCacheTableName()) . '_expire';
	}

	/**
	 * Returns the global state key that records an event of the cache table: `created` or `flushed`.
	 * The key names the connection and the table, so caches with one table name in different
	 * databases keep their own state. The connection is its {@see getConnectionID ConnectionID},
	 * its {@see getConnectionString ConnectionString}, or the default SQLite database, in that
	 * order; it is hashed, so a connection string is not written to the global state.
	 * @param string $event the event the key records.
	 * @return string the global state key.
	 * @since 4.3.3
	 */
	protected function getTableStateKey(string $event): string
	{
		if (($connection = $this->getConnectionID()) !== '') {
			$connection = 'id:' . $connection;
		} elseif (($connection = (string) $this->getConnectionString()) !== '') {
			$connection = 'dsn:' . $connection;
		} else {
			$connection = 'sqlite:' . $this->getSqliteDatabaseName();
		}
		return 'TDbCache:' . sha1($connection) . ':' . $this->getCacheTableName() . ':' . $event;
	}

	/**
	 * Flush expired values from cache depending on {@see \Prado\Caching\TDbCache::setFlushInterval() FlushInterval}
	 * @param bool $force override {@see \Prado\Caching\TDbCache::setFlushInterval() FlushInterval} and force deletion of expired items
	 * @since 3.1.5
	 */
	public function flushCacheExpired($force = false)
	{
		$interval = $this->getFlushInterval();
		if (!$force && $interval === 0) {
			return;
		}

		$key = $this->getTableStateKey('flushed');
		$now = time();
		$next = $interval + (int) $this->getApplication()->getGlobalState($key, 0);

		if ($force || $next <= $now) {
			if (!$this->_cacheInitialized) {
				$this->initializeCache();
			}
			Prado::trace(($force ? 'Force flush of expired items: ' : 'Flush expired items: ') . $this->getConnectionID() . ', ' . $this->_cacheTable, TDbCache::class);
			$sql = 'DELETE FROM ' . $this->_cacheTable . ' WHERE expire<>0 AND expire<' . $now;
			$this->getDbConnection()->createCommand($sql)->execute();
			$this->getApplication()->setGlobalState($key, $now);
		}
	}

	/**
	 * @param object $sender the object raising fxGetCronTaskInfos.
	 * @param mixed $param the parameter
	 * @since 4.2.0
	 */
	public function fxGetCronTaskInfos($sender, $param)
	{
		return new TCronTaskInfo('dbcacheflushexpired', $this->getId() . '->flushCacheExpired(true)', $this, Prado::localize('DbCache Flush Expired Keys'), Prado::localize('This manually clears out the expired keys of TDbCache.'));
	}

	/**
	 * @return int Interval in sec expired items will be removed from cache. Default to 60
	 * @since 3.1.5
	 */
	public function getFlushInterval()
	{
		return $this->_flushInterval;
	}

	/**
	 * Sets interval expired items will be removed from cache
	 *
	 * To disable automatic deletion of expired items,
	 * e.g. for external flushing via cron you can set value to '0'
	 *
	 * @param int $value Interval in sec
	 * @since 3.1.5
	 */
	public function setFlushInterval($value)
	{
		$this->_flushInterval = (int) $value;
	}

	/**
	 * Active on every getDbConnection.
	 * @return ?bool What kind of activation for the connection on retrieving.
	 * @since 4.3.3
	 */
	protected function getDbConnectionActivationType(): ?bool
	{
		return true;
	}

	/**
	 * If there is a custom Db Connection that isn't referenced by ConnectionID.
	 * @return ?TDbConnection the custom DB connection, or null if not implemented
	 * @since 4.3.3
	 */
	protected function getCustomDbConnection(): ?TDbConnection
	{
		$connectionString = $this->getConnectionString();
		if (empty($connectionString)) {
			return null;
		}
		$db = new TDbConnection();
		$db->setConnectionString($connectionString);
		if ($this->_username !== '') {
			$db->setUsername($this->getUsername());
		}
		if ($this->_password !== '') {
			$db->setPassword($this->_password);
		}
		return $db;
	}

	/**
	 * @return string the SQLite database filename within the PRADO runtime path.
	 * @since 4.3.3
	 */
	protected function getSqliteDatabaseName()
	{
		return 'sqlite3.cache';
	}

	/**
	 * @return string The Data Source Name, or DSN, contains the information required to connect to the database.
	 */
	public function getConnectionString()
	{
		return $this->_connectionString;
	}

	/**
	 * @param string $value The Data Source Name, or DSN, contains the information required to connect to the database.
	 * @see http://www.php.net/manual/en/function.pdo-construct.php
	 */
	public function setConnectionString($value)
	{
		$this->_connectionString = $value;
	}

	/**
	 * @return string the username for establishing DB connection. Defaults to empty string.
	 */
	public function getUsername()
	{
		return $this->_username;
	}

	/**
	 * @param string $value the username for establishing DB connection
	 */
	public function setUsername($value)
	{
		$this->_username = $value;
	}

	/**
	 * @return string the password for establishing DB connection. Defaults to empty string.
	 */
	public function getPassword()
	{
		return $this->_password;
	}

	/**
	 * @param string $value the password for establishing DB connection
	 */
	public function setPassword(#[\SensitiveParameter] $value)
	{
		$this->_password = $value;
	}

	/**
	 * @return string the name of the DB table to store cache content. Defaults to 'pradocache'.
	 * @see setAutoCreateCacheTable
	 */
	public function getCacheTableName()
	{
		return $this->_cacheTable;
	}

	/**
	 * Sets the name of the DB table to store cache content.
	 * Note, if {@see \Prado\Caching\TDbCache::setAutoCreateCacheTable() AutoCreateCacheTable} is false
	 * and you want to create the DB table manually by yourself,
	 * you need to make sure the DB table is of the following structure:
	 * ```sql
	 * CREATE TABLE pradocache (itemkey CHAR(128), value BLOB, expire INT)
	 * CREATE INDEX IX_itemkey ON pradocache (itemkey)
	 * CREATE INDEX IX_pradocache_expire ON pradocache (expire)
	 * ```
	 *
	 * Note, some DBMS might not support BLOB type. In this case, replace 'BLOB' with a suitable
	 * binary data type (e.g. LONGBLOB in MySQL, BYTEA in PostgreSQL.)
	 *
	 * Important: Make sure that the indices are non-unique!
	 *
	 * @param string $value the name of the DB table to store cache content, an SQL identifier
	 * @throws \Prado\Exceptions\TInvalidDataValueException if the name is not an SQL identifier
	 * @see setAutoCreateCacheTable
	 */
	public function setCacheTableName($value)
	{
		$this->_cacheTable = $this->ensureSqlIdentifier(TPropertyValue::ensureString($value), 'CacheTableName');
	}

	/**
	 * @return bool whether the cache DB table should be automatically created if not exists. Defaults to true.
	 * @see setAutoCreateCacheTable
	 */
	public function getAutoCreateCacheTable()
	{
		return $this->_autoCreate;
	}

	/**
	 * @param bool $value whether the cache DB table should be automatically created if not exists.
	 * @see setCacheTableName
	 */
	public function setAutoCreateCacheTable($value)
	{
		$this->_autoCreate = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * Retrieves a value from cache with a specified key.
	 * This is the implementation of the method declared in the parent class.
	 * @param string $key a unique key identifying the cached value
	 * @return false|string the value stored in cache, false if the value is not in the cache or expired.
	 */
	protected function getValue($key)
	{
		if (!$this->_cacheInitialized) {
			$this->initializeCache();
		}

		$sql = 'SELECT value FROM ' . $this->_cacheTable . ' WHERE itemkey=:key AND (expire=0 OR expire>=' . time() . ') ORDER BY expire DESC';
		$db = $this->getDbConnection();
		return unserialize($this->runCacheCommand($sql, [':key' => [$key, $db::PARAM_STR]], 'queryScalar'));
	}

	/**
	 * Stores a value identified by a key in cache.
	 * This is the implementation of the method declared in the parent class.
	 *
	 * @param string $key the key identifying the value to be cached
	 * @param string $value the value to be cached
	 * @param int $expire the number of seconds in which the cached value will expire. 0 means never expire.
	 * @return bool true if the value is successfully stored into cache, false otherwise
	 */
	protected function setValue($key, $value, $expire)
	{
		if (!$this->_cacheInitialized) {
			$this->initializeCache();
		}
		$db = $this->getDbConnection();
		$driver = $db->getDriverName();
		if (in_array($driver, [TDbDriver::DRIVER_MYSQL, TDbDriver::EXTENSION_MYSQLI, TDbDriver::DRIVER_SQLITE, TDbDriver::DRIVER_IBM, TDbDriver::DRIVER_OCI, TDbDriver::DRIVER_SQLSRV, TDbDriver::EXTENSION_MSSQL, TDbDriver::DRIVER_DBLIB, TDbDriver::DRIVER_PGSQL])) {
			$expire = ($expire <= 0) ? 0 : time() + $expire;
			if (in_array($driver, [TDbDriver::DRIVER_MYSQL, TDbDriver::EXTENSION_MYSQLI, TDbDriver::DRIVER_SQLITE])) {
				$sql = "REPLACE INTO {$this->_cacheTable} (itemkey,value,expire) VALUES (:key,:value,$expire)";
			} elseif ($driver === TDbDriver::DRIVER_PGSQL) {
				$sql = "INSERT INTO {$this->_cacheTable} (itemkey, value, expire) VALUES (:key, :value, $expire) " .
					"ON CONFLICT (itemkey) DO UPDATE SET value = EXCLUDED.value, expire = EXCLUDED.expire";
			} else {
				$sql = "MERGE INTO {$this->_cacheTable} AS c " .
				"USING (SELECT :key AS itemkey, :value AS value, $expire AS expire) AS data " .
				"ON c.itemkey = data.itemkey " .
				"WHEN MATCHED THEN " .
					"UPDATE SET c.value = data.value, c.expire = data.expire " .
				"WHEN NOT MATCHED THEN " .
					"INSERT (itemkey, value, expire) " .
					"VALUES (data.itemkey, data.value, data.expire)";
			}
			try {
				$this->runCacheCommand($sql, [':key' => [$key, $db::PARAM_STR], ':value' => [serialize($value), $db::PARAM_LOB]]);
				return true;
			} catch (\Exception $e) {
				return false;
			}
		} else {
			$isCurrentTransaction = $this->getDbConnection()->getCurrentTransaction();
			$transaction = $this->getDbConnection()->getCurrentTransaction() ?? $this->getDbConnection()->beginTransaction();

			$this->deleteValue($key);
			$return = $this->addValue($key, $value, $expire);

			if (!$isCurrentTransaction) {
				$transaction->commit();
			}

			return $return;
		}
	}

	/**
	 * Stores a value identified by a key into cache if the cache does not contain this key.
	 * This is the implementation of the method declared in the parent class.
	 *
	 * @param string $key the key identifying the value to be cached
	 * @param string $value the value to be cached
	 * @param int $expire the number of seconds in which the cached value will expire. 0 means never expire.
	 * @return bool true if the value is successfully stored into cache, false otherwise
	 */
	protected function addValue($key, $value, $expire)
	{
		if (!$this->_cacheInitialized) {
			$this->initializeCache();
		}
		$expire = ($expire <= 0) ? 0 : time() + $expire;
		$sql = "INSERT INTO {$this->_cacheTable} (itemkey,value,expire) VALUES(:key,:value,$expire)";
		$db = $this->getDbConnection();
		try {
			$this->runCacheCommand($sql, [':key' => [$key, $db::PARAM_STR], ':value' => [serialize($value), $db::PARAM_LOB]]);
			return true;
		} catch (\Exception $e) {
			return false;
		}
	}

	/**
	 * Deletes a value with the specified key from cache
	 * This is the implementation of the method declared in the parent class.
	 * @param string $key the key of the value to be deleted
	 * @return bool if no error happens during deletion
	 */
	protected function deleteValue($key)
	{
		if (!$this->_cacheInitialized) {
			$this->initializeCache();
		}

		$db = $this->getDbConnection();
		$this->runCacheCommand("DELETE FROM {$this->_cacheTable} WHERE itemkey=:key", [':key' => [$key, $db::PARAM_STR]]);
		return true;
	}

	/**
	 * Deletes all values from cache.
	 * Be careful of performing this operation if the cache is shared by multiple applications.
	 * @return bool if no error happens during flush
	 */
	public function flush()
	{
		if (!$this->_cacheInitialized) {
			$this->initializeCache();
		}
		try {
			$this->runCacheCommand("DELETE FROM {$this->_cacheTable}");
		} catch (\Exception $e) {
			return false;
		}
		return true;
	}

	/**
	 * Runs a command on the cache table, and runs it once more after initializing the
	 * table again when it fails. Each attempt creates and binds its own command, since a
	 * driver that prepares a statement as it is bound, such as SQLite, fails there for a
	 * missing table.
	 * @param string $sql the SQL statement.
	 * @param array<string, array{0: mixed, 1: int}> $params the value and PDO type of each parameter, by name.
	 * @param string $method the {@see \Prado\Data\TDbCommand} method that runs the command: `execute` or `queryScalar`.
	 * @throws \Exception if the second attempt fails.
	 * @return mixed the result of $method.
	 * @since 4.3.3
	 */
	protected function runCacheCommand(string $sql, array $params = [], string $method = 'execute'): mixed
	{
		$attempt = function () use ($sql, $params, $method): mixed {
			$command = $this->getDbConnection()->createCommand($sql);
			foreach ($params as $name => [$value, $type]) {
				$command->bindValue($name, $value, $type);
			}
			return $command->$method();
		};
		try {
			return $attempt();
		} catch (\Exception $e) {
			$this->initializeCache(true);
			return $attempt();
		}
	}
}
