<?php

/**
 * TDbPropertiesTrait class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Data;

use Prado\Data\IDataConnection;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\Data\DataGateway\TTableGateway;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Prado;
use Prado\TPropertyValue;

/**
 * TDbPropertiesTrait trait
 *
 * This trait provides database connection management functionality for classes
 * that need to connect to a database. It supports both explicit connection
 * configuration via a TDataSourceConfig module ID and automatic SQLite
 * database creation when no connection is specified.
 *
 * Classes using this trait can override:
 * - getSqliteDatabaseName() to enable automatic SQLite database creation in the runtime path
 * - getConnectionInvalidExceptionKey() to customize the exception message when ConnectionID is invalid
 * - getConnectionRequiredExceptionKey() to customize the exception message when no connection is configured
 *
 * The SQLite database in the runtime path uses the {@see setSqliteJournalMode SqliteJournalMode}
 * journal, WAL by default since 4.4.0.  A connection given by ConnectionID keeps its own
 * {@see TDbConnection::setSqliteJournalMode() SqliteJournalMode}.
 *
 * There is a {@see getTableGateway()} method to access a database connection via {@see TTableGateway}.
 * This provides an abstraction to the databases.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 */
trait TDbPropertiesTrait
{
	/**
	 * @var string the ID of TDataSourceConfig module
	 */
	private $_connID = '';

	/**
	 * @var string the {@see TDbSqliteJournalMode} of the SQLite database in the runtime path
	 * @since 4.4.0
	 */
	private $_sqliteJournalMode = TDbSqliteJournalMode::Wal;

	/**
	 * @var ?IDataConnection the DB connection instance
	 */
	private $_conn;

	/**
	 * @var ?TTableGateway[] the cache of table gateways
	 */
	private $_gateways;

	/**
	 * Database class destruct.
	 *
	 * This calls deactivateDbConnection(true) and then parent::__destruct() if available.
	 * It ensures the database connection is properly closed when the object is destroyed.
	 */
	public function __destruct()
	{
		$this->deactivateDbConnection(true);
		if (is_callable([parent::class, '__destruct'])) {
			parent::__destruct();
		}
	}

	/**
	 * Gets the ID of a TDataSourceConfig module.
	 *
	 * The datasource module will be used to establish the DB connection
	 * that will be used by the class implementing this trait.
	 *
	 * @return string the ID of a TDataSourceConfig module. Defaults to empty string, meaning not set.
	 */
	public function getConnectionID(): string
	{
		return $this->_connID;
	}

	/**
	 * Sets the ID of a TDataSourceConfig module.
	 *
	 * The datasource module will be used to establish the DB connection
	 * that will be used by the class implementing this trait.
	 *
	 * @param mixed $value ID of the TDataSourceConfig module
	 */
	public function setConnectionID($value)
	{
		$this->_connID = $value;
	}

	/**
	 * @return string the journal mode of the SQLite database in the runtime path, a {@see TDbSqliteJournalMode}
	 *   name, or empty to keep the mode of the database file.  Defaults to `Wal`.
	 * @since 4.4.0
	 */
	public function getSqliteJournalMode(): string
	{
		return $this->_sqliteJournalMode;
	}

	/**
	 * Sets the journal mode of the SQLite database in the runtime path, which the class creates when
	 * {@see setConnectionID ConnectionID} is empty ({@see TDbConnection::setSqliteJournalMode()}).
	 * It takes effect when the connection is created.
	 * @param ?string $value a {@see TDbSqliteJournalMode} name in any case; null or empty keeps the mode of the database file.
	 * @throws TInvalidDataValueException if the value is not a journal mode.
	 * @since 4.4.0
	 */
	public function setSqliteJournalMode($value): void
	{
		$this->_sqliteJournalMode = ($value === null || $value === '') ? '' : TPropertyValue::ensureEnum($value, TDbSqliteJournalMode::class);
	}

	/**
	 * Gets the database connection.
	 *
	 * If no connection has been established, it will be created via
	 * createDbConnection() and activated.
	 *
	 * @throws TConfigurationException if the connection cannot be established
	 * @return IDataConnection the database connection that may be used to retrieve data.
	 */
	public function getDbConnection(): IDataConnection
	{
		$activation = $this->getDbConnectionActivationType();
		if ($this->_conn === null) {
			$this->_conn = $this->createDbConnection();
			if ($activation === false) {
				$this->_conn->setActive(true);
			}
		}
		if ($activation === true) {
			$this->_conn->setActive(true);
		}
		return $this->_conn;
	}

	/**
	 * Checks if a database connection has been established.
	 * @return bool true if a connection exists, false otherwise
	 */
	public function getHasDbConnection(): bool
	{
		return $this->_conn !== null;
	}

	/**
	 * Deactivates the database connection.
	 *
	 * When the Connection is present, this sets the connection active to false.
	 * Optionally dereferences the connection entirely.
	 *
	 * @param bool $clearConnection Default false. When true, dereferences and clears the Connection.
	 * @return static The current object
	 */
	public function deactivateDbConnection(bool $clearConnection = false): static
	{
		if ($this->getHasDbConnection()) {
			$this->_conn->setActive(false);
			if ($clearConnection) {
				$this->_conn = null;
			}
		}
		return $this;
	}

	/**
	 * How to activate the Connection on retrieval.
	 * null is not activated, false is on instancing, and true for every time.
	 * @return ?bool What kind of activation for the connection on retrieving.
	 */
	protected function getDbConnectionActivationType(): ?bool
	{
		return false;
	}

	/**
	 * Creates the DB connection.
	 *
	 * If no ConnectionID is available, this will try to start a sqlite database
	 * if the subclass has a name via getSqliteDatabaseName(). The sqlite database
	 * lives in the application runtime path, so it needs an application.
	 *
	 * @param ?string $connectionID the module ID for TDataSourceConfig. If null, uses getConnectionID().
	 * @throws TConfigurationException if the module ID is invalid, or empty without a sqlite database in a runtime path.
	 * @return IDataConnection the created DB connection
	 */
	protected function createDbConnection(?string $connectionID = null): IDataConnection
	{
		if ($connectionID === null) {
			$connectionID = $this->getConnectionID();
		}
		$app = null;
		if (method_exists($this, 'getApplication')) {
			if (($v = $this->getApplication()) && $v->isa(\Prado\TApplication::class)) {
				$app = $v;
			}
		}
		if (!$app) {
			$app = Prado::getApplication();
		}
		if ($connectionID !== '') {
			$conn = $app?->getModule($connectionID);
			if ($conn instanceof TDataSourceConfig) {
				return $conn->getDbConnection();
			} else {
				throw new TConfigurationException(
					$this->getConnectionInvalidExceptionKey(),
					$connectionID,
					array_slice(explode('\\', static::class), -1)[0]
				);
			}
		} else {
			if ($db = $this->getCustomDbConnection()) {
				return $db;
			}
			$runtimePath = $app?->getRuntimePath();
			if (($sqliteFile = $this->getSqliteDatabaseName()) && $runtimePath !== null) {
				$db = new TDbConnection();
				$dbFile = $runtimePath . DIRECTORY_SEPARATOR . $sqliteFile;
				$db->setConnectionString('sqlite:' . $dbFile);
				$db->setSqliteJournalMode($this->getSqliteJournalMode());
				return $db;
			} else {
				throw new TConfigurationException(
					$this->getConnectionRequiredExceptionKey(),
					'ConnectionID',
					array_slice(explode('\\', static::class), -1)[0]
				);
			}
		}
	}

	/**
	 * This is for the using class to override with their own custom connection when the
	 * ConnectionID is missing.
	 * @return ?TDbConnection the custom DB connection, or null if not implemented
	 */
	protected function getCustomDbConnection(): ?TDbConnection
	{
		return null;
	}

	/**
	 * Returns the name of the SQLite database file to create.
	 *
	 * When the class overrides this method, createDbConnection will try to
	 * start a sqlite database in the PRADO Runtime Path.
	 *
	 * @return ?string if the using class wants a sqlite db then return the name, otherwise null
	 */
	protected function getSqliteDatabaseName(): ?string
	{
		return null;
	}

	/**
	 * Returns the error message key when createDbConnection could not find the ConnectionID.
	 *
	 * Subclasses can override this to provide custom error message keys.
	 *
	 * @return string the error message key
	 */
	protected function getConnectionInvalidExceptionKey(): string
	{
		return 'dbproperties_connectionid_invalid';
	}

	/**
	 * Returns the error message key when createDbConnection has no ConnectionID and no sqlite database.
	 *
	 * Subclasses can override this to provide custom error message keys.
	 *
	 * @return string the error message key
	 */
	protected function getConnectionRequiredExceptionKey(): string
	{
		return 'dbproperties_property_required';
	}

	/**
	 * Returns a cached TTableGateway instance for the specified table.
	 *
	 * The TTableGateway provides database agnostic table access. Gateway instances
	 * are cached per table name to avoid creating duplicate gateways.
	 *
	 * @param string $tableName the name of the table for the Gateway
	 * @param bool $cache
	 * @return TTableGateway the table gateway instance
	 */
	public function getTableGateway(string $tableName, bool $cache = true): TTableGateway
	{
		if ($cache) {
			if ($this->_gateways === null) {
				$this->_gateways = [];
			}
			if (isset($this->_gateways[$tableName])) {
				return $this->_gateways[$tableName];
			}
		}
		$gateway = new TTableGateway($tableName, $this->getDbConnection());
		if ($cache) {
			$this->_gateways[$tableName] = $gateway;
		}
		return $gateway;
	}

	/**
	 * Validates a configured SQL identifier, such as a table or column name, that is
	 * written into SQL.  An identifier is one to three parts separated by `.`.  Each part
	 * is a plain name of letters, digits, `_`, and `$` that does not start with a digit,
	 * or a name quoted with back-ticks, double quotes, or square brackets that does not
	 * contain its closing quote.
	 * @param string $value the identifier.
	 * @param string $property the property that holds the identifier, for the error message.
	 * @throws TInvalidDataValueException when the identifier is not valid.
	 * @return string the identifier.
	 * @since 4.4.0
	 */
	protected function ensureSqlIdentifier(string $value, string $property): string
	{
		$part = '(?:[A-Za-z_][A-Za-z0-9_$]*|`[^`\x00]+`|"[^"\x00]+"|\[[^\]\x00]+\])';
		if (!preg_match('/^' . $part . '(?:\.' . $part . '){0,2}$/D', $value)) {
			throw new TInvalidDataValueException('dbproperties_identifier_invalid', $property, static::class, $value);
		}
		return $value;
	}
}
