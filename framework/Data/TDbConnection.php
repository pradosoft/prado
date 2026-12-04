<?php

/**
 * TDbConnection class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Data;

use PDO;
use PDOException;
use Prado\Data\Common\IDbMetaData;
use Prado\Data\Common\TDbMetaData;
use Prado\Data\IDataTransaction;
use Prado\Data\IDbConnection;
use Prado\Exceptions\TDbException;
use Prado\Prado;
use Prado\TPropertyValue;

/**
 * TDbConnection class
 *
 * TDbConnection represents a PHP PDO connection to a database.
 *
 * TDbConnection works together with {@see \Prado\Data\TDbCommand},
 * {@see \Prado\Data\TDbDataReader} and {@see \Prado\Data\TDbTransaction} to
 * provide data access to various DBMS in a common set of APIs. They are a
 * thin wrapper of the {@see http://www.php.net/manual/en/ref.pdo.php PDO}
 * PHP extension.
 *
 * To establish a connection, set {@see setActive Active} to true after
 * specifying {@see setConnectionString ConnectionString},
 * {@see setUsername Username} and {@see setPassword Password}.
 *
 * Since 4.3.3, the connection charset can be set (for all PDO drivers except
 * IBM DB2) via the {@see setCharset Charset} property using driver-independent
 * IANA-style names such as 'UTF-8' or 'ISO-8859-1'; the value is translated to
 * the driver-specific format automatically.
 *
 * Since 4.3.3, MySQL and PostgreSQL connections can be made over a Unix domain
 * socket by setting the {@see setSocket Socket} property to the socket path.
 * For MySQL the path must point to the socket file itself (e.g.
 * `/var/run/mysqld/mysqld.sock`); the `host=` and `port=` parameters are
 * removed from the DSN and `unix_socket=<path>` is injected.  For PostgreSQL
 * the path must be the directory that contains the socket file (e.g.
 * `/var/run/postgresql`); libpq treats any `host=` value that starts with `/`
 * as a socket directory, so the existing `host=` parameter is replaced (or
 * injected when absent).  The internal ConnectionString is never mutated; the
 * socket path is applied to a temporary copy of the DSN each time the
 * connection opens.  Other drivers ignore the Socket property.
 *
 * Firebird (firebird), SQL Server (sqlsrv, dblib), and Oracle (oci) do not
 * support runtime charset switching via SQL; their charset must be configured
 * before the connection is opened (it is injected into the DSN automatically).
 * IBM DB2 (ibm) has no charset support at all.
 *
 * The driver-specific charset name in use can be retrieved from an active
 * connection via {@see getDatabaseCharset()}.  Live charset discovery (by
 * querying the server) is supported for mysql, pgsql, sqlite, and firebird;
 * for other drivers the resolved charset property value is returned.  These
 * charsets inspect the dns for overriding charset to retrieve it for the
 * property, or sets the charset in the dns from the property.
 *
 * PostgreSQL and SQLite do not support DSN-level charset; both apply their
 * charset via a post-connect command.  PostgreSQL issues `SET client_encoding TO ?`
 * unconditionally.  SQLite issues `PRAGMA encoding = <value>`, which only
 * takes effect on a brand-new database with no tables; on existing databases
 * it is silently ignored and the encoding established at creation time is
 * preserved.  In either case the connection's Charset property is synced to
 * the database's actual encoding after connect.
 *
 * Since 4.4.0, a SQLite connection sets the journal mode of its database file when it opens,
 * through the {@see setSqliteJournalMode SqliteJournalMode} property ({@see TDbSqliteJournalMode}).
 * A rollback journal that the database's directory cannot create falls back to the `persist`
 * or `memory` journal ({@see applySqliteJournalMode}).  Other drivers ignore the property.
 *
 * The following example shows how to create a TDbConnection instance and
 * establish the actual connection:
 * ```php
 * $connection = new TDbConnection($dsn, $username, $password [, $charset]);
 * $connection->Active = true;
 * ```
 *
 * After the DB connection is established, one can execute an SQL statement
 * like the following:
 * ```php
 * $command=$connection->createCommand($sqlStatement);
 * $command->execute();   // a non-query SQL statement execution
 * // or execute an SQL query and fetch the result set
 * $reader=$command->query();
 *
 * // each $row is an array representing a row of data
 * foreach($reader as $row) ...
 * ```
 *
 * One can do prepared SQL execution and bind parameters to the prepared SQL:
 * ```php
 * $command=$connection->createCommand($sqlStatement);
 * $command->bindParameter($name1,$value1);
 * $command->bindParameter($name2,$value2);
 * $command->execute();
 * ```
 *
 * To use transaction, do like the following:
 * ```php
 * $transaction=$connection->beginTransaction();
 * try
 * {
 *    $connection->createCommand($sql1)->execute();
 *    $connection->createCommand($sql2)->execute();
 *    //.... other SQL executions
 *    $transaction->commit();
 * }
 * catch(Exception $e)
 * {
 *    $transaction->rollBack();
 * }
 * ```
 *
 * TDbConnection provides a set of methods to support setting and querying
 * of certain DBMS attributes, such as {@see getNullConversion NullConversion}.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Brad Anderson <belisoful@icloud.com> Charset, TDbDriverCapabilities
 * @since 3.0
 */
class TDbConnection extends \Prado\TComponent implements IDbConnection
{
	/**
	 * @since 3.1.7
	 */
	public const DEFAULT_TRANSACTION_CLASS = \Prado\Data\TDbTransaction::class;

	/**
	 * PDO bindings for the {@see IDataConnection} parameter-type tokens.
	 * @since 4.3.3
	 */
	public const PARAM_NULL = PDO::PARAM_NULL;
	public const PARAM_INT = PDO::PARAM_INT;
	public const PARAM_STR = PDO::PARAM_STR;
	public const PARAM_LOB = PDO::PARAM_LOB;
	public const PARAM_BOOL = PDO::PARAM_BOOL;

	private $_dsn = '';
	private $_username = '';
	private $_password = '';
	private $_charset = '';
	private $_socket = '';

	/**
	 * @var string the {@see TDbSqliteJournalMode} applied when a SQLite connection opens; empty keeps the file's mode.
	 * @since 4.4.0
	 */
	private $_sqliteJournalMode = '';
	private $_attributes = [];
	private $_active = false;

	private $_pdo;
	/**
	 * @var ?TDbTransaction
	 */
	private $_transaction;

	/**
	 * @var bool Whether {@see beginTransaction()} turned `PDO::ATTR_AUTOCOMMIT` off
	 *   for the current transaction; {@see completeTransaction()} turns it back on.
	 * @since 4.4.0
	 */
	private $_autoCommitSuspended = false;

	/**
	 * @var ?IDbMetaData
	 */
	private $_dbMeta;

	/**
	 * @var string Fully-qualified class name used to allocate transaction objects.
	 *   Defaults to {@see DEFAULT_TRANSACTION_CLASS} (TDbTransaction).
	 *   Never null: {@see setTransactionClass} resets to the default on empty/null input.
	 * @since 3.1.7
	 */
	private $_transactionClass = self::DEFAULT_TRANSACTION_CLASS;

	/**
	 * Constructor.
	 *
	 * The DB connection is not established until {@see setActive Active} is set
	 * to true.
	 *
	 * @param string $dsn The Data Source Name containing the information required
	 *   to connect to the database.
	 * @param string $username The user name for the DSN string.
	 * @param string $password The password for the DSN string.
	 * @param string $charset Charset for the connection (driver-independent name,
	 *   e.g. 'UTF-8').  Not supported for IBM DB2 (ibm).  For SQL Server and Oracle
	 *   the value is applied at DSN level before the connection opens; for other
	 *   drivers it is applied after connect.  Defaults to empty (server default).
	 * @see http://www.php.net/manual/en/function.PDO-construct.php
	 */
	public function __construct($dsn = '', $username = '', #[\SensitiveParameter] $password = '', $charset = '')
	{
		$this->_dsn = $dsn;
		$this->_username = $username;
		$this->_password = $password;
		$this->_charset = $charset;
		parent::__construct();
	}

	/**
	 * Excludes non-serializable and connection-runtime state from serialization.
	 *
	 * `_pdo` is excluded because PDO instances are never serializable.
	 * `_active` is excluded because the connection cannot survive serialization;
	 * it will be `false` (the declared default) after deserialization and the
	 * caller is responsible for reopening it.
	 * `_transaction` and `_autoCommitSuspended` are excluded because an in-flight
	 * transaction requires a live PDO; without one it would be inconsistent after
	 * deserialization.
	 * `_dbMeta` is excluded when null because it is a lazy-loaded cache that
	 * will be repopulated on first use; a populated instance is worth keeping.
	 *
	 * Note: the connection is intentionally NOT closed during serialization
	 * because serializing does not necessarily mean the connection is no longer
	 * needed in the current process.
	 *
	 * @param array $exprops by reference, list of property names to exclude.
	 * @since 4.4.0
	 */
	protected function _getZappableSleepProps(&$exprops)
	{
		parent::_getZappableSleepProps($exprops);
		$exprops[] = "\0" . TDbConnection::class . "\0_pdo";
		$exprops[] = "\0" . TDbConnection::class . "\0_active";
		$exprops[] = "\0" . TDbConnection::class . "\0_transaction";
		$exprops[] = "\0" . TDbConnection::class . "\0_autoCommitSuspended";
		if ($this->_dbMeta === null) {
			$exprops[] = "\0" . TDbConnection::class . "\0_dbMeta";
		}
	}

	/**
	 * @return array list of available PDO drivers
	 * @see http://www.php.net/manual/en/function.PDO-getAvailableDrivers.php
	 */
	public static function getAvailableDrivers()
	{
		return PDO::getAvailableDrivers();
	}

	/**
	 * @return bool whether the DB connection is established
	 */
	public function getActive()
	{
		return $this->_active;
	}

	/**
	 * Open or close the DB connection.
	 * @param bool $value whether to open or close DB connection
	 * @throws TDbException if connection fails
	 */
	public function setActive($value)
	{
		$value = TPropertyValue::ensureBoolean($value);
		if ($value !== $this->_active) {
			if ($value) {
				$this->open();
			} else {
				$this->close();
			}
		}
	}

	/**
	 * Creates the PDO instance of the connection with {@see getUsername Username},
	 * {@see getPassword Password}, and the attributes: the driver subclass (`Pdo\Pgsql`,
	 * `Pdo\Sqlite`, `Pdo\Mysql`, ...) through `PDO::connect()` on PHP 8.4 and later, which
	 * holds the driver methods, and a `PDO` on earlier versions.
	 * @param string $dsn the data source name with the charset applied
	 * @return PDO the connection
	 * @since 4.4.0
	 */
	protected function createPdoInstance(string $dsn): PDO
	{
		if (method_exists(PDO::class, 'connect')) {
			// PDO::connect() exists on PHP 8.4 and later.
			return PDO::connect($dsn, $this->getUsername(), $this->getPassword(), $this->_attributes); // @codeCoverageIgnore
		}
		return new PDO($dsn, $this->getUsername(), $this->getPassword(), $this->_attributes);
	}

	/**
	 * Opens DB connection if it is currently not
	 * @throws TDbException if connection fails
	 */
	protected function open()
	{
		$pdo = $this->getPdoInstance();

		if ($pdo !== null) {
			return;
		}

		$dsn = $this->applySocketToDsn($this->getConnectionString());
		$charsetInDsn = $this->extractCharsetFromDsn($dsn);

		try {
			$pdo = $this->_pdo = $this->createPdoInstance($this->applyCharsetToDsn($dsn));

			$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$this->_active = true;
			$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

			foreach (TDbDriverCapabilities::getPostConnectAttributes($driver) as $attr => $value) {
				$pdo->setAttribute($attr, $value);
			}

			// If DSN had a charset, it takes precedence -> reset charset property if different
			if ($charsetInDsn !== null) {
				$newPropCharset = TDbDriverCapabilities::unresolveCharset($charsetInDsn, $driver);
				if (TDbDriverCapabilities::canonicalizeCharset($this->_charset) !==
					TDbDriverCapabilities::canonicalizeCharset($newPropCharset)) {
					$this->_charset = $newPropCharset;
				}
			} elseif ($this->_charset !== '') {
				//allow only certain charsets (ahem: sqlsrv)
				$accepted = TDbDriverCapabilities::getDsnAcceptedCharsets($driver);
				if ($accepted !== null) {
					$resolved = TDbDriverCapabilities::resolveCharset($this->_charset, $driver);
					if (!in_array($resolved, $accepted, true)) {
						$this->_charset = '';
					}
				}
			}

			if (TDbDriverCapabilities::requiresPostConnectCharset($driver)) {
				// PostgreSQL: no DSN charset parameter; charset applied via SET client_encoding TO ?
				$this->setConnectionCharset($this->getCharset());
			}

			if (TDbDriverCapabilities::requiresPostConnectCharsetReadback($driver)) {
				// SQLite: apply PRAGMA encoding first (silently ignored when tables exist),
				// then always read back the actual encoding so _charset reflects what the
				// database really has rather than what was requested.
				if ($this->getCharset() !== '') {
					$this->setConnectionCharset($this->getCharset());
				}
				$charsetQuerySql = TDbDriverCapabilities::getCharsetQuerySql($driver);
				if ($charsetQuerySql !== null) {
					$actual = $pdo->query($charsetQuerySql)->fetchColumn();
					if ($actual !== false && $actual !== '') {
						$this->_charset = TDbDriverCapabilities::unresolveCharset((string) $actual, $driver);
					}
				}
			}

			foreach (TDbDriverCapabilities::getPostConnectSql($driver) as $sql) {
				$pdo->exec($sql);
			}

			if ($driver === TDbDriver::DRIVER_SQLITE && ($mode = $this->getSqliteJournalMode()) !== '') {
				$this->applySqliteJournalMode($mode);
			}
		} catch (PDOException $e) {
			$this->_pdo = null;
			$this->_active = false;
			if (($file = $this->getSqliteDatabaseFile()) !== null && !is_writable(dirname($file))) {
				throw new TDbException('dbconnection_sqlite_directory_readonly', $file, dirname($file), $e->getMessage());
			}
			throw new TDbException('dbconnection_open_failed', $e->getMessage());
		}
	}

	/**
	 * Extracts the charset value from a DSN string, if present.
	 *
	 * Uses the driver-specific DSN pattern from
	 * {@see TDbDriverCapabilities::getCharsetDsnPattern} to detect a charset
	 * directive in the DSN, and returns the value if found.
	 *
	 * This is used during connection opening to capture any charset that was
	 * embedded in the DSN so it can be unresolved back to the PRADO charset
	 * via {@see TDbDriverCapabilities::unresolveCharset}.
	 *
	 * @param string $dsn the DSN string to inspect
	 * @return ?string the charset value from the DSN, or null if not present
	 * @since 4.4.0
	 */
	protected function extractCharsetFromDsn(string $dsn): ?string
	{
		$driver = $this->extractDriverFromDsn($dsn);
		if ($driver === null) {
			return null;
		}

		$existingPattern = TDbDriverCapabilities::getCharsetDsnPattern($driver);
		if ($existingPattern !== null && preg_match($existingPattern, $dsn, $matches)) {
			return trim($matches[1]);
		}

		return null;
	}

	/**
	 * Closes the currently active DB connection.
	 * It does nothing if the connection is already closed.  An open transaction ends first
	 * ({@see TDbTransaction::endOnClose()}); when it was rolled back, its
	 * {@see TDbTransaction::onRollback() OnRollback} is raised after the connection closes.
	 */
	protected function close()
	{
		$transaction = $this->_transaction;
		$rolledBack = $transaction instanceof TDbTransaction && $transaction->endOnClose();
		$this->_pdo = null;
		$this->_active = false;
		$this->_autoCommitSuspended = false;
		if ($rolledBack) {
			$transaction->onRollback();
		}
	}

	/**
	 * Apply the connection charset via a driver-appropriate SQL command.
	 *
	 * MySQL uses  SET NAMES <charset>.
	 * PostgreSQL uses  SET client_encoding TO <charset>.
	 * SQLite uses  PRAGMA encoding = <charset>  which can only take effect
	 * before any tables are created; errors are silently ignored so the method
	 * is safe to call on any SQLite connection regardless of state.
	 * Firebird, Oracle (oci), SQL Server (sqlsrv, dblib), and IBM DB2 (ibm) do not
	 * support runtime charset switching via SQL; their charset is injected into
	 * the DSN before the connection opens by {@see applyCharsetToDsn}.
	 * Changing Charset after the connection is already active has no effect for
	 * those drivers.
	 *
	 * All charset values are resolved through {@see TDbDriverCapabilities::resolveCharset}
	 * before being sent to the database, so universal names like 'UTF-8' or
	 * 'ISO-8859-1' work across all supported drivers without any
	 * driver-specific knowledge from the caller.
	 * @param ?string $charset
	 * @since 3.1.2
	 */
	protected function setConnectionCharset(?string $charset = null)
	{
		if ($charset === null) {
			$charset = $this->getCharset();
		}

		if ($charset === '' || $this->getActive() === false) {
			return;
		}
		$pdo = $this->getPdoInstance();
		$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
		$charset = TDbDriverCapabilities::resolveCharset($charset, $driver);

		if (($pragmaSql = TDbDriverCapabilities::getCharsetPragmaSql($driver)) !== null) {
			try {	// SQLite, and only before tables are created.
				$pdo->exec(sprintf($pragmaSql, $pdo->quote($charset)));
			} catch (PDOException $e) {
				// Silently ignored.
			}
			return;
		}

		if (($sql = TDbDriverCapabilities::getCharsetSetSql($driver)) !== null) {
			if (str_contains($sql, '%s')) {
				// exec-based path (e.g. PostgreSQL): SET does not accept bind
				// parameters in prepared statements; quote the value directly.
				$pdo->exec(sprintf($sql, $pdo->quote($charset)));
			} else {
				// prepared-statement path (e.g. MySQL)
				$pdo->prepare($sql)->execute([$charset]);
			}
			return;
		}

		if (TDbDriverCapabilities::getCharsetDsnParam($driver) !== null) {
			// Driver configures charset via DSN (Firebird, Oracle, SQL Server);
			// runtime switching via SQL is not supported.
			return;
		}

		if (!TDbDriverCapabilities::supportsCharset($driver)) {
			// Driver has no charset support at all (IBM DB2); silently ignore.
			return;
		}

		throw new TDbException('dbconnection_unsupported_driver_charset', $driver);
	}

	/**
	 * @return string the Unix domain socket path used for MySQL or PostgreSQL
	 *   connections, or empty string when TCP/IP is used.
	 * @since 4.4.0
	 */
	public function getSocket(): string
	{
		return $this->_socket;
	}

	/**
	 * Sets the Unix domain socket path for MySQL or PostgreSQL connections.
	 *
	 * When non-empty, {@see applySocketToDsn} rewrites the DSN before the
	 * connection opens:
	 *   - MySQL: `host=` and `port=` are removed; `unix_socket=<path>` is
	 *     prepended.  Pass the full path to the socket file (e.g.
	 *     `/var/run/mysqld/mysqld.sock`).
	 *   - PostgreSQL: `host=` is replaced with `host=<path>` (libpq treats a
	 *     leading `/` as a socket directory).  Pass the directory that contains
	 *     the socket file (e.g. `/var/run/postgresql`).
	 *   - Other drivers: the Socket value is stored but ignored.
	 *
	 * The {@see getConnectionString ConnectionString} is never mutated; the
	 * socket path is applied to a temporary copy of the DSN on each open.
	 * Setting Socket while the connection is already active has no effect until
	 * the next {@see setActive open}.
	 *
	 * @param string $value the Unix socket path, or empty string to use TCP/IP.
	 * @since 4.4.0
	 */
	public function setSocket(string $value): void
	{
		$this->_socket = TPropertyValue::ensureString($value);
	}

	/**
	 * Returns the DSN string with Unix socket parameters applied for the
	 * current driver when {@see $_socket} is set.
	 *
	 * This method is called by {@see open} before the PDO instance is created,
	 * immediately before {@see applyCharsetToDsn}, so that both transformations
	 * operate on the correct DSN.
	 *
	 * The internal {@see $_dsn} field is never mutated; the method returns a
	 * (potentially modified) copy.  If the socket path is empty, or the driver
	 * does not support Unix sockets (i.e.
	 * {@see TDbDriverCapabilities::getSocketDsnParam} returns null), the DSN is
	 * returned unchanged.
	 *
	 * The driver-specific rewriting strategy is fully described by three
	 * capability methods:
	 *  - {@see TDbDriverCapabilities::getSocketDsnParam} — the DSN parameter to
	 *    inject or replace (e.g. `unix_socket` for MySQL, `host` for PostgreSQL).
	 *  - {@see TDbDriverCapabilities::getSocketDsnConflictParam} — if this
	 *    parameter is already present the DSN is returned unchanged (DSN wins).
	 *  - {@see TDbDriverCapabilities::getSocketDsnParamsToRemove} — parameters
	 *    stripped before injection (e.g. `host` and `port` for MySQL).
	 *
	 * @param string $dsn the raw DSN string (as returned by
	 *   {@see getConnectionString()}, though in practice this is always the
	 *   first transformation applied before charset injection).
	 * @return string the DSN, with socket parameters applied when appropriate.
	 * @since 4.4.0
	 */
	protected function applySocketToDsn(string $dsn): string
	{
		$socket = $this->getSocket();
		if ($socket === '' || $dsn === '') {
			return $dsn;
		}

		$driver = $this->extractDriverFromDsn($dsn);
		if ($driver === null) {
			return $dsn;
		}

		$injectParam = TDbDriverCapabilities::getSocketDsnParam($driver);
		if ($injectParam === null) {
			// Driver does not support a DSN socket path (sqlite, oci, sqlsrv, …).
			return $dsn;
		}

		$colonPos = strpos($dsn, ':');
		$prefix = substr($dsn, 0, $colonPos + 1);
		$paramStr = substr($dsn, $colonPos + 1);

		// Parse semicolon-delimited params into an ordered list.
		$pairs = array_values(array_filter(array_map('trim', explode(';', $paramStr))));

		// If a conflict param is present the caller already embedded a socket
		// directive; honour it and leave the DSN unchanged (DSN wins).
		$conflictParam = TDbDriverCapabilities::getSocketDsnConflictParam($driver);
		if ($conflictParam !== null) {
			foreach ($pairs as $pair) {
				if (preg_match('/^\s*' . preg_quote($conflictParam, '/') . '\s*=/i', $pair)) {
					return $dsn;
				}
			}
		}

		// Strip DSN parameters that are incompatible with socket mode (e.g.
		// MySQL's host= and port= must be removed before unix_socket= is injected).
		$removeParams = TDbDriverCapabilities::getSocketDsnParamsToRemove($driver);
		if ($removeParams !== []) {
			$removePattern = '/^\s*(' . implode('|', array_map('preg_quote', $removeParams)) . ')\s*=/i';
			$pairs = array_values(array_filter($pairs, fn ($p) => !preg_match($removePattern, $p)));
		}

		// Replace an existing inject param in-place, or prepend it when absent.
		$replaced = false;
		$result = [];
		foreach ($pairs as $pair) {
			if (preg_match('/^\s*' . preg_quote($injectParam, '/') . '\s*=/i', $pair)) {
				$result[] = $injectParam . '=' . $socket;
				$replaced = true;
			} else {
				$result[] = $pair;
			}
		}
		if (!$replaced) {
			array_unshift($result, $injectParam . '=' . $socket);
		}

		return $prefix . implode(';', $result);
	}

	/**
	 * Returns the DSN string with a charset parameter appended for the current
	 * driver, if {@see $_charset} is set and the DSN does not already contain
	 * a charset directive.
	 *
	 * This method is called by {@see open} before the PDO instance is created so
	 * that drivers which only support charset configuration at connection time
	 * (Oracle, SQL Server) receive the correct encoding without requiring the
	 * caller to embed a driver-specific parameter in the DSN manually.
	 *
	 * The internal {@see $_dsn} field is never mutated; the method returns a
	 * (potentially modified) copy.  DSN charset takes priority: if the caller
	 * already included a charset directive in the DSN it is left unchanged.
	 *
	 * Driver capabilities (parameter name, detection pattern, and accepted values)
	 * are provided by {@see TDbDriverCapabilities::getCharsetDsnParam},
	 * {@see TDbDriverCapabilities::getCharsetDsnPattern}, and
	 * {@see TDbDriverCapabilities::getDsnAcceptedCharsets}.
	 * PostgreSQL, SQLite, and IBM DB2 have no DSN charset parameter and are
	 * returned unchanged.  For drivers with a restricted allowlist (e.g. pdo_sqlsrv,
	 * which only accepts 'UTF-8' or 'SQLSRV_ENC_CHAR'), the charset is silently
	 * omitted from the DSN when the resolved value is not in the allowlist; {@see open}
	 * then clears the Charset property so {@see getDatabaseCharset} reflects the
	 * actual connection state rather than the unmet user intent.
	 *
	 * @param string $dsn the raw DSN string as set by the caller
	 * @return string the DSN, with a charset parameter appended if required
	 * @since 4.3.3
	 */
	protected function applyCharsetToDsn(string $dsn): string
	{
		$charset = $this->getCharset();
		if ($charset === '' || $dsn === '') {
			return $dsn;
		}

		$driver = $this->getDriverName();
		$paramName = TDbDriverCapabilities::getCharsetDsnParam($driver);

		if ($paramName === null) {
			// Driver does not use a DSN charset parameter (pgsql, sqlite, ibm, …).
			return $dsn;
		}

		// If the caller already embedded a charset directive, honour it (DSN wins).
		$existingPattern = TDbDriverCapabilities::getCharsetDsnPattern($driver);
		if ($existingPattern !== null && preg_match($existingPattern, $dsn)) {
			return $dsn;
		}

		$resolved = TDbDriverCapabilities::resolveCharset($charset, $driver);

		// Some drivers only accept a restricted set of values in the DSN charset
		// parameter (e.g. pdo_sqlsrv only accepts 'UTF-8' or 'SQLSRV_ENC_CHAR').
		// If the resolved value is not in the allowlist, skip DSN injection to
		// avoid a connection failure.
		$accepted = TDbDriverCapabilities::getDsnAcceptedCharsets($driver);
		if ($accepted !== null && !in_array($resolved, $accepted, true)) {
			return $dsn;
		}

		return $dsn . ';' . $paramName . '=' . $resolved;
	}

	/**
	 * @return string The Data Source Name, or DSN, contains the information required to connect to the database.
	 */
	public function getConnectionString()
	{
		return $this->_dsn;
	}

	/**
	 * @param string $value The Data Source Name, or DSN, contains the information required to connect to the database.
	 * @see http://www.php.net/manual/en/function.PDO-construct.php
	 */
	public function setConnectionString($value)
	{
		$this->_dsn = TPropertyValue::ensureString($value);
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
		$this->_username = TPropertyValue::ensureString($value);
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
		$this->_password = (string) $value; //Sensitive
	}

	/**
	 * @return string the charset used for database connection. Defaults to empty string.
	 * @see getDatabaseCharset to read the charset actually reported by the active connection.
	 */
	public function getCharset()
	{
		return $this->_charset;
	}

	/**
	 * @param string $value the charset used for database connection
	 */
	public function setCharset($value)
	{
		$driver = $this->getActive() ? $this->getDriverName() : null;
		if ($driver !== null && !TDbDriverCapabilities::supportsRuntimeCharsetSet($driver)) {
			throw new TDbException('dbconnection_charset_unchangeable', $driver);
		}
		$value = TPropertyValue::ensureString($value);
		$this->_charset = $value;
		$this->setConnectionCharset($value);

		// SQLite: PRAGMA encoding is silently ignored when tables already exist.
		// Read back the actual encoding so _charset reflects what the DB has,
		// not what was requested.
		if ($driver !== null && TDbDriverCapabilities::requiresPostConnectCharsetReadback($driver)) {
			$charsetQuerySql = TDbDriverCapabilities::getCharsetQuerySql($driver);
			if ($charsetQuerySql !== null) {
				$actual = $this->getPdoInstance()->query($charsetQuerySql)->fetchColumn();
				if ($actual !== false && $actual !== '') {
					$this->_charset = TDbDriverCapabilities::unresolveCharset((string) $actual, $driver);
				}
			}
		}
	}

	/**
	 * Returns the charset currently reported by the active database connection.
	 *
	 * Unlike {@see getCharset}, which returns the value stored in the Charset
	 * property, this method queries the database directly so the result always
	 * reflects the real connection state — useful for verifying that a charset
	 * was applied correctly or for discovering the server default when no Charset
	 * was configured.
	 *
	 * Driver query used:
	 *   mysql    — SELECT @@character_set_client
	 *   pgsql    — SELECT pg_client_encoding()
	 *   sqlite   — PRAGMA encoding
	 *   firebird — MON$ATTACHMENTS ⋈ RDB$CHARACTER_SETS; falls back to the
	 *              resolved Charset property value if the MONITOR privilege is
	 *              absent
	 *   oci, sqlsrv, dblib, ibm — charset is configured at the DSN
	 *              level and cannot be queried cheaply; returns the charset
	 *              name as resolved for the driver from the Charset property
	 *
	 * When the connection is not active, returns the raw Charset property value
	 * (same as {@see getCharset}).  On query failure, falls back to the stored
	 * Charset property value.
	 *
	 * @return string the charset in use, or empty string if none was configured
	 * @since 4.3.3
	 */
	public function getDatabaseCharset()
	{
		if (!$this->getActive() || $this->getPdoInstance() === null) {
			return $this->getCharset();
		}
		$driver = $this->getDriverName();
		try {
			$sql = TDbDriverCapabilities::getCharsetQuerySql($driver);
			if ($sql !== null) {
				$result = $this->createCommand($sql)->queryScalar();
				if ($result !== false && $result !== null) {
					return (string) $result;
				}
				return TDbDriverCapabilities::resolveCharset($this->getCharset(), $driver);
			}
			// Drivers that configure charset via DSN (oci, sqlsrv, dblib, ibm):
			// return the charset name as it was resolved for this driver so the caller
			// can confirm what was injected into the connection string.
			return TDbDriverCapabilities::resolveCharset($this->getCharset(), $driver);
		} catch (\Throwable $e) {
			return $this->_charset;
		}
	}

	/**
	 * @return string the SQLite journal mode set when the connection opens, a {@see TDbSqliteJournalMode}
	 *   name.  Defaults to empty, which keeps the mode of the database file.
	 * @since 4.4.0
	 */
	public function getSqliteJournalMode(): string
	{
		return $this->_sqliteJournalMode;
	}

	/**
	 * Sets the SQLite journal mode set when the connection opens.  An active SQLite connection
	 * sets it at once ({@see applySqliteJournalMode}).  Other drivers ignore it.
	 * @param ?string $value a {@see TDbSqliteJournalMode} name in any case; null or empty keeps the mode of the database file.
	 * @throws \Prado\Exceptions\TInvalidDataValueException if the value is not a journal mode.
	 * @since 4.4.0
	 */
	public function setSqliteJournalMode($value): void
	{
		$value = ($value === null || $value === '') ? '' : TPropertyValue::ensureEnum($value, TDbSqliteJournalMode::class);
		$this->_sqliteJournalMode = $value;
		if ($value !== '' && $this->getActive() && $this->getDriverName() === TDbDriver::DRIVER_SQLITE) {
			$this->applySqliteJournalMode($value);
		}
	}

	/**
	 * @return ?string the journal mode of the active SQLite connection, in lower case as SQLite reports it;
	 *   null when the connection is inactive or not SQLite.
	 * @since 4.4.0
	 */
	public function getDatabaseSqliteJournalMode(): ?string
	{
		if (!$this->getActive() || $this->getDriverName() !== TDbDriver::DRIVER_SQLITE) {
			return null;
		}
		return strtolower((string) $this->getPdoInstance()->query('PRAGMA journal_mode')->fetchColumn());
	}

	/**
	 * @return ?string the database file of a `sqlite:` connection string; null for another driver,
	 *   an in-memory or temporary database, or a `file:` URI.
	 * @since 4.4.0
	 */
	protected function getSqliteDatabaseFile(): ?string
	{
		$dsn = $this->getConnectionString();
		if (strncasecmp($dsn, TDbDriver::DRIVER_SQLITE . ':', 7) !== 0) {
			return null;
		}
		$file = substr($dsn, 7);
		if ($file === '' || $file === ':memory:' || strncasecmp($file, 'file:', 5) === 0) {
			return null;
		}
		return $file;
	}

	/**
	 * Sets the journal mode of the active SQLite connection and returns the mode in effect.
	 *
	 * SQLite answers a mode the database cannot take with the mode it keeps.  A rollback journal
	 * (`delete`, `truncate`, `persist`) creates its `-journal` file in the database's directory, so
	 * on a database file outside an in-memory or temporary database:
	 * - the directory is writable → the mode in effect stays.
	 * - `truncate` or `persist`, and the `-journal` file exists and is writable → the mode in effect stays.
	 * - the `-journal` file exists and is writable → `persist`, which reuses the file.
	 * - otherwise → `memory`.  Writes continue, and a crash during a write transaction can corrupt the database.
	 *
	 * A WAL database whose `-wal` and `-shm` files exist keeps working in a read-only directory, so
	 * `wal` stays.  A fallback, and a mode SQLite did not take, log a warning.
	 * @param string $mode a {@see TDbSqliteJournalMode} name.
	 * @return string the journal mode in effect, in lower case.
	 * @since 4.4.0
	 */
	protected function applySqliteJournalMode(string $mode): string
	{
		$requested = strtolower($mode);
		$actual = $this->setSqlitePragmaJournalMode($requested);
		if (($file = $this->getSqliteDatabaseFile()) === null) {
			return $actual;
		}
		$journal = $file . '-journal';
		$journalWritable = is_file($journal) && is_writable($journal);
		$rollback = in_array($actual, ['delete', 'truncate', 'persist'], true);
		if ($rollback && !is_writable(dirname($file)) && !($actual !== 'delete' && $journalWritable)) {
			$fallback = $journalWritable ? 'persist' : 'memory';
			$kept = $actual;
			$actual = $this->setSqlitePragmaJournalMode($fallback);
			Prado::warning("SQLite database '{$file}' uses the '{$actual}' journal: its directory cannot create the '{$kept}' journal file.", TDbConnection::class);
		} elseif ($actual !== $requested) {
			Prado::warning("SQLite database '{$file}' kept the '{$actual}' journal mode; '{$requested}' was requested.", TDbConnection::class);
		}
		return $actual;
	}

	/**
	 * Runs `PRAGMA journal_mode` on the active SQLite connection.  A mode SQLite refuses with an
	 * error reads the mode in effect.
	 * @param string $mode the lower case journal mode.
	 * @return string the journal mode in effect, in lower case.
	 * @since 4.4.0
	 */
	protected function setSqlitePragmaJournalMode(string $mode): string
	{
		$pdo = $this->getPdoInstance();
		try {
			$actual = $pdo->query('PRAGMA journal_mode = ' . $mode)->fetchColumn();
		} catch (PDOException $e) {
			$actual = $pdo->query('PRAGMA journal_mode')->fetchColumn();
		}
		return strtolower((string) $actual);
	}

	/**
	 * @return PDO the PDO instance, null if the connection is not established yet
	 */
	public function getPdoInstance()
	{
		return $this->_pdo;
	}

	/**
	 * Creates a command for execution.
	 *
	 * The concrete {@see TDbCommand} subclass is selected via
	 * {@see TDbDriverCapabilities::getCommandClass()} so that driver-specific
	 * behaviour (e.g. the pdo_oci prepared-statement workaround in
	 * {@see \Prado\Data\Common\Oracle\TOracleDbCommand}) is applied
	 * automatically without any driver checks in calling code.
	 *
	 * @param string $sql SQL statement associated with the new command.
	 * @throws TDbException if the connection is not active
	 * @return TDbCommand the DB command
	 */
	public function createCommand($sql)
	{
		$this->assertActive();
		$class = TDbDriverCapabilities::getCommandClass($this->getDriverName());
		return new $class($this, $sql);
	}

	/**
	 * Returns the transaction begun by {@see beginTransaction()} while it is active,
	 * or null if none is open.  Use this to check for an active transaction.
	 * Code that defers work until the commit attaches to its {@see TDbTransaction::onCommit OnCommit} event.
	 * @return ?TDbTransaction the active transaction, or null.
	 */
	public function getCurrentTransaction()
	{
		if ($this->_transaction !== null && $this->_transaction->getActive()) {
			return $this->_transaction;
		}
		return null;
	}

	/**
	 * Returns the last {@see TDbTransaction} object associated with this
	 * connection, whether or not it is still active.
	 *
	 * This is the transaction stored internally when {@see beginTransaction()}
	 * was last called.  It differs from {@see getCurrentTransaction()}, which
	 * returns non-null only while the transaction is open.
	 *
	 * @return ?TDbTransaction the last transaction object, or null if
	 *   {@see beginTransaction()} has never been called on this connection.
	 * @since 4.3.3
	 */
	public function getLastTransaction(): ?TDbTransaction
	{
		return $this->_transaction;
	}

	/**
	 * Creates a new {@see IDataTransaction} for this connection.
	 *
	 * @throws TDbException if {@see getTransactionClass TransactionClass} does not create an {@see IDataTransaction}.
	 * @return IDataTransaction A new transaction from this connection.
	 * @since 4.4.0
	 */
	protected function createTransaction(): IDataTransaction
	{
		$transaction = Prado::createComponent($this->getTransactionClass(), $this);
		if (!($transaction instanceof IDataTransaction)) {
			throw new TDbException('dbconnection_transaction_class_invalid', get_debug_type($transaction), IDataTransaction::class);
		}
		return $transaction;
	}

	/**
	 * Starts a transaction.
	 *
	 * Throws {@see TDbException} if the connection is not active, or if a
	 * transaction is already open (i.e. {@see getCurrentTransaction()} returns
	 * non-null). Commit or roll back the current transaction before starting
	 * a new one.
	 *
	 * Each call allocates a **new** {@see TDbTransaction} object and stores it
	 * as the last transaction via {@see getLastTransaction()}.
	 *
	 * For pdo_firebird, a pre-begin flush (PDO::commit()) is issued before
	 * PDO::beginTransaction() to clear Firebird's always-running implicit
	 * transaction; without this the driver throws "There is already an active
	 * transaction".  pdo_firebird before PHP 8.4 also commits every statement while
	 * `PDO::ATTR_AUTOCOMMIT` is on, so autocommit is turned off until the transaction
	 * ends and {@see getAutoCommit()} reads false meanwhile
	 * ({@see TDbDriverCapabilities::requiresAutoCommitOffInTransaction()}).
	 *
	 * @throws TDbException if the connection is not active, or if a transaction
	 *   is already open with uncommitted work.
	 * @return TDbTransaction the transaction object for the new work unit.
	 */
	public function beginTransaction()
	{
		$this->assertActive();

		if ($this->_transaction !== null && $this->_transaction->getActive()) {
			throw new TDbException('dbconnection_active_transaction');
		}

		// Create the transaction object before the database transaction begins, so an
		// invalid TransactionClass never leaves a database transaction open.
		$transaction = $this->createTransaction();
		if (!($transaction instanceof TDbTransaction)) {
			throw new TDbException('dbconnection_transaction_class_invalid', get_debug_type($transaction), TDbTransaction::class);
		}

		$pdo = $this->getPdoInstance();
		if (TDbDriverCapabilities::requiresPreBeginTransactionFlush($this->getDriverName())) {
			// Firebird keeps an implicit transaction alive at all times; commit it
			// before calling PDO::beginTransaction() so the driver does not throw
			// "There is already an active transaction".
			try {
				$pdo->commit();
			} catch (PDOException $e) {
			}
		}
		$this->suspendAutoCommit();
		try {
			$pdo->beginTransaction();
		} catch (PDOException $e) {
			$this->resumeAutoCommit();
			throw $e;
		}
		$this->_transaction = $transaction;
		return $this->_transaction;
	}

	/**
	 * Commits the currently active transaction.  Issues the underlying
	 * {@see \PDO::commit()}, then {@see completeTransaction()} runs any
	 * driver-specific post-flush and deactivates the transaction object, and
	 * finally the transaction raises {@see TDataTransaction::onCommit() OnCommit}.
	 * A commit that throws raises nothing and leaves the transaction active, so it
	 * can still be rolled back; a handler exception propagates after the commit.
	 * Returns null if the connection is inactive, false if no transaction is active.
	 * @return ?bool true on commit, false if no active transaction, null if connection inactive.
	 * @since 4.3.3
	 */
	public function commit(): ?bool
	{
		if (!$this->getActive()) {
			return null;
		}
		$txn = $this->_transaction;
		if ($txn === null || !$txn->getActive()) {
			return false;
		}
		$committed = $this->_pdo->commit();
		$this->completeTransaction();
		if ($committed !== false) {
			$txn->onCommit();
		}
		return true;
	}

	/**
	 * Rolls back the currently active transaction.  Issues the underlying
	 * {@see \PDO::rollBack()}, then {@see completeTransaction()} runs any
	 * driver-specific post-flush and deactivates the transaction object, and
	 * finally the transaction raises {@see TDataTransaction::onRollback() OnRollback}.
	 * A rollback that throws raises nothing and rethrows; when the database no
	 * longer holds the transaction (it ended on the PDO instance), the transaction
	 * object is deactivated first because its outcome is unknown, so a new
	 * transaction can begin.  A handler exception propagates after the rollback.
	 * Returns null if the connection is inactive, false if no transaction is active.
	 * @return ?bool true on rollback, false if no active transaction, null if connection inactive.
	 * @since 4.3.3
	 */
	public function rollback(): ?bool
	{
		if (!$this->getActive()) {
			return null;
		}
		$txn = $this->_transaction;
		if ($txn === null || !$txn->getActive()) {
			return false;
		}
		try {
			$rolledBack = $this->_pdo->rollBack();
		} catch (PDOException $e) {
			if (!$this->_pdo->inTransaction()) {
				$txn->deactivate();
				$this->resumeAutoCommit();
			}
			throw $e;
		}
		$this->completeTransaction();
		if ($rolledBack !== false) {
			$txn->onRollback();
		}
		return true;
	}

	/**
	 * Runs any driver-specific post-completion flush, deactivates the current
	 * transaction, and turns autocommit back on when {@see beginTransaction()}
	 * turned it off.  For pdo_firebird the flush commits the implicit
	 * transaction that the driver opens immediately after every commit or
	 * rollback, so the next snapshot reflects the completed work.  Called by
	 * {@see commit()} and {@see rollback()} after the PDO call succeeds.
	 */
	protected function completeTransaction(): void
	{
		try {
			$driver = $this->_pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
		} catch (PDOException | \Error $e) {
			$driver = null;
		}
		if ($driver !== null && TDbDriverCapabilities::requiresPostTransactionFlush($driver)) {
			try {
				$this->_pdo->commit();
			} catch (PDOException | \Error $e) {
			}
		}
		$this->_transaction->deactivate();
		$this->resumeAutoCommit();
	}

	/**
	 * Turns `PDO::ATTR_AUTOCOMMIT` off for the transaction about to begin when the
	 * driver would otherwise commit each of its statements
	 * ({@see TDbDriverCapabilities::requiresAutoCommitOffInTransaction()}) and
	 * autocommit is on.
	 * @since 4.4.0
	 */
	protected function suspendAutoCommit(): void
	{
		if (!TDbDriverCapabilities::requiresAutoCommitOffInTransaction($this->getDriverName())) {
			return;
		}
		$pdo = $this->getPdoInstance();
		if (!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)) {
			return;
		}
		$pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
		$this->_autoCommitSuspended = true;
	}

	/**
	 * Turns `PDO::ATTR_AUTOCOMMIT` back on when {@see suspendAutoCommit()} turned it off.
	 * @since 4.4.0
	 */
	protected function resumeAutoCommit(): void
	{
		if (!$this->_autoCommitSuspended) {
			return;
		}
		$this->getPdoInstance()->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
		$this->_autoCommitSuspended = false;
	}

	/**
	 * Returns the fully-qualified class name used to create transaction objects.
	 *
	 * The default is {@see DEFAULT_TRANSACTION_CLASS} (`TDbTransaction`).
	 * The property is never null: passing null or an empty string to
	 * {@see setTransactionClass} resets it to the default.
	 *
	 * @return string fully-qualified transaction class name.
	 * @since 3.1.7
	 */
	public function getTransactionClass(): string
	{
		return $this->_transactionClass;
	}

	/**
	 * Sets the fully-qualified class name used to create transaction objects.
	 *
	 * Pass null or an empty string to reset to {@see DEFAULT_TRANSACTION_CLASS}.
	 * The supplied class must be instantiable with a single {@see TDbConnection}
	 * argument and must extend {@see TDbTransaction}; {@see beginTransaction()}
	 * throws a {@see TDbException} for any other class.
	 *
	 * @param ?string $value fully-qualified transaction class name, or null/empty to reset.
	 * @since 3.1.7
	 */
	public function setTransactionClass($value)
	{
		if (empty($value)) {
			$value = self::DEFAULT_TRANSACTION_CLASS;
		} else {
			$value = TPropertyValue::ensureString($value);
		}
		$this->_transactionClass = $value;
	}

	/**
	 * Returns the ID of the last inserted row or sequence value.  An empty sequence name passes
	 * `null` to PDO, so PostgreSQL returns the last value of any sequence (`LASTVAL()`) instead
	 * of failing on `CURRVAL('')`.
	 * @param ?string $sequenceName name of the sequence object (required by some DBMS), or empty for none
	 * @return string the row ID of the last row inserted, or the last value retrieved from the sequence object
	 * @see http://www.php.net/manual/en/function.PDO-lastInsertId.php
	 */
	public function getLastInsertID($sequenceName = '')
	{
		$this->assertActive();
		return $this->getPdoInstance()->lastInsertId($sequenceName === '' ? null : $sequenceName);
	}

	/**
	 * Quotes a string value for use in a query.
	 *
	 * If `$str` is `null`, the SQL literal `NULL` is returned without quoting,
	 * because {@see \PDO::quote()} on `null` is deprecated as of PHP 8.2 and
	 * may return `false` instead of a valid SQL string.
	 *
	 * @param ?string $string string to be quoted, or null to produce SQL NULL.
	 * @return ?string the properly quoted string, or the literal `'NULL'`.
	 * @see http://www.php.net/manual/en/function.PDO-quote.php
	 */
	public function quoteString($string)
	{
		$this->assertActive();
		if ($string === null) {
			return 'NULL';
		}
		return $this->getPdoInstance()->quote($string);
	}

	/**
	 * Quotes a table name for use in a query.
	 * @param string $name $name table name
	 * @return string the properly quoted table name
	 */
	public function quoteTableName($name)
	{
		return $this->getDbMetaData()->quoteTableName($name);
	}

	/**
	 * Quotes a column name for use in a query.
	 * @param string $name $name column name
	 * @return string the properly quoted column name
	 */
	public function quoteColumnName($name)
	{
		return $this->getDbMetaData()->quoteColumnName($name);
	}

	/**
	 * Quotes a column alias for use in a query.
	 * @param string $name $name column name
	 * @return string the properly quoted column alias
	 */
	public function quoteColumnAlias($name)
	{
		return $this->getDbMetaData()->quoteColumnAlias($name);
	}

	/**
	 * Returns the SQL metadata helper of this connection, created on first use.
	 * The helper must be an {@see IDbMetaData}, because this connection quotes
	 * table and column names through it.
	 * @throws TDbException if the driver's metadata handler is not an {@see IDbMetaData}.
	 * @return IDbMetaData the SQL metadata helper for this connection.
	 */
	public function getDbMetaData()
	{
		if ($this->_dbMeta === null) {
			$meta = TDbMetaData::getInstance($this);
			if (!($meta instanceof IDbMetaData)) {
				throw new TDbException('dbmetadata_not_meta_data', get_debug_type($meta), IDbMetaData::class);
			}
			$this->_dbMeta = $meta;
		}
		return $this->_dbMeta;
	}

	/**
	 * @return string|TDbColumnCaseMode the case of the column names
	 */
	public function getColumnCase()
	{
		switch ($this->getAttribute(PDO::ATTR_CASE)) {
			case PDO::CASE_LOWER:
				return TDbColumnCaseMode::LowerCase;
			case PDO::CASE_UPPER:
				return TDbColumnCaseMode::UpperCase;
			case PDO::CASE_NATURAL:
			default:
				return TDbColumnCaseMode::Preserved;
		}
	}

	/**
	 * @param string|TDbColumnCaseMode $value the case of the column names
	 */
	public function setColumnCase($value)
	{
		$cases = [
			TDbColumnCaseMode::Preserved => PDO::CASE_NATURAL,
			TDbColumnCaseMode::LowerCase => PDO::CASE_LOWER,
			TDbColumnCaseMode::UpperCase => PDO::CASE_UPPER,
		];
		$this->setAttribute(PDO::ATTR_CASE, $cases[TPropertyValue::ensureEnum($value, TDbColumnCaseMode::class)]);
	}

	/**
	 * @return string|TDbNullConversionMode how the null and empty strings are converted
	 */
	public function getNullConversion()
	{
		switch ($this->getAttribute(PDO::ATTR_ORACLE_NULLS)) {
			case PDO::NULL_EMPTY_STRING:
				return TDbNullConversionMode::EmptyStringToNull;
			case PDO::NULL_TO_STRING:
				return TDbNullConversionMode::NullToEmptyString;
			case PDO::NULL_NATURAL:
			default:
				return TDbNullConversionMode::Preserved;
		}
	}

	/**
	 * @param string|TDbNullConversionMode $value how the null and empty strings are converted
	 */
	public function setNullConversion($value)
	{
		$modes = [
			TDbNullConversionMode::Preserved => PDO::NULL_NATURAL,
			TDbNullConversionMode::EmptyStringToNull => PDO::NULL_EMPTY_STRING,
			TDbNullConversionMode::NullToEmptyString => PDO::NULL_TO_STRING,
		];
		$this->setAttribute(PDO::ATTR_ORACLE_NULLS, $modes[TPropertyValue::ensureEnum($value, TDbNullConversionMode::class)]);
	}

	/**
	 * Returns whether DML statements are automatically committed outside an
	 * explicit transaction.
	 *
	 * Reads the live `PDO::ATTR_AUTOCOMMIT` attribute from the connection.
	 * Returns `false` without querying PDO when the driver does not expose this
	 * attribute (i.e. when {@see getHasAutoCommit()} is false).
	 *
	 * @return bool true if auto-commit is enabled, false otherwise or when the
	 *   driver does not support the `PDO::ATTR_AUTOCOMMIT` attribute.
	 */
	public function getAutoCommit()
	{
		if (!$this->getHasAutoCommit()) {
			return false;
		}
		return (bool) $this->getAttribute(PDO::ATTR_AUTOCOMMIT);
	}

	/**
	 * Enables or disables auto-commit on the connection.
	 *
	 * When the driver does not expose `PDO::ATTR_AUTOCOMMIT` (i.e. when
	 * {@see getHasAutoCommit()} is false) this method is a silent no-op.
	 *
	 * @param bool $value true to enable auto-commit, false to disable it.
	 */
	public function setAutoCommit($value)
	{
		if (!$this->getHasAutoCommit()) {
			return;
		}
		$this->setAttribute(PDO::ATTR_AUTOCOMMIT, TPropertyValue::ensureBoolean($value));
	}

	/**
	 * Returns whether the current driver exposes the `PDO::ATTR_AUTOCOMMIT`
	 * attribute.
	 *
	 * Delegates to {@see TDbDriverCapabilities::hasAutoCommitAttribute}. When
	 * this returns false, {@see getAutoCommit()} always returns false and
	 * {@see setAutoCommit()} is a no-op.  Drivers known to expose the attribute
	 * include mysql, pgsql, oci, sqlsrv, dblib, and ibm.  An inactive connection
	 * without a connection string has no driver yet and reports true, so an
	 * AutoCommit set before the ConnectionString applies when the connection opens.
	 *
	 * @return bool true if the driver exposes `PDO::ATTR_AUTOCOMMIT`.
	 * @since 4.4.0
	 */
	public function getHasAutoCommit(): bool
	{
		if (!$this->getActive() && $this->getConnectionString() === '') {
			return true;
		}
		return TDbDriverCapabilities::hasAutoCommitAttribute($this->getDriverName());
	}

	/**
	 * @return bool whether the connection is persistent or not
	 * Some DBMS (such as sqlite) may not support this feature.
	 */
	public function getPersistent()
	{
		return $this->getAttribute(PDO::ATTR_PERSISTENT);
	}

	/**
	 * @param bool $value whether the connection is persistent or not
	 * Some DBMS (such as sqlite) may not support this feature.
	 */
	public function setPersistent($value)
	{
		return $this->setAttribute(PDO::ATTR_PERSISTENT, TPropertyValue::ensureBoolean($value));
	}

	/**
	 * @return string name of the DB driver
	 */
	public function getDriverName()
	{
		if ($this->getActive()) {
			return $this->getAttribute(PDO::ATTR_DRIVER_NAME);
		}

		$dsn = $this->getConnectionString();
		$driver = $this->extractDriverFromDsn($dsn);
		if ($driver === null) {
			throw new TDbException('dbconnection_connection_inactive');
		}
		return $driver;
	}

	/**
	 * @return string the version information of the DB driver
	 */
	public function getClientVersion()
	{
		return $this->getAttribute(PDO::ATTR_CLIENT_VERSION);
	}

	/**
	 * @return string the status of the connection
	 * Some DBMS (such as sqlite) may not support this feature.
	 */
	public function getConnectionStatus()
	{
		return $this->getAttribute(PDO::ATTR_CONNECTION_STATUS);
	}

	/**
	 * @return bool whether the connection performs data prefetching
	 */
	public function getPrefetch()
	{
		return $this->getAttribute(PDO::ATTR_PREFETCH);
	}

	/**
	 * @return string the information of DBMS server
	 */
	public function getServerInfo()
	{
		return $this->getAttribute(PDO::ATTR_SERVER_INFO);
	}

	/**
	 * @return string the version information of DBMS server
	 */
	public function getServerVersion()
	{
		return $this->getAttribute(PDO::ATTR_SERVER_VERSION);
	}

	/**
	 * @return int timeout settings for the connection
	 */
	public function getTimeout()
	{
		return $this->getAttribute(PDO::ATTR_TIMEOUT);
	}

	/**
	 * Obtains a specific DB connection attribute information.
	 * @param int $name the attribute to be queried
	 * @return mixed the corresponding attribute information
	 * @see http://www.php.net/manual/en/function.PDO-getAttribute.php
	 */
	public function getAttribute($name)
	{
		$pdo = $this->getPdoInstance();
		if ($pdo instanceof PDO) {
			$this->assertActive();
			return $pdo->getAttribute($name);
		} else {
			return $this->_attributes[$name] ?? null;
		}
	}

	/**
	 * Sets an attribute on the database connection.
	 * @param int $name the attribute to be set
	 * @param mixed $value the attribute value
	 * @see http://www.php.net/manual/en/function.PDO-setAttribute.php
	 */
	public function setAttribute($name, $value)
	{
		$pdo = $this->getPdoInstance();
		if ($pdo instanceof PDO) {
			$pdo->setAttribute($name, $value);
		} else {
			$this->_attributes[$name] = $value;
		}
	}

	/**
	 * Throws a {@see TDbException} if the connection is not currently active.
	 *
	 * Call this at the top of any method that requires an open connection.
	 *
	 * @throws TDbException if the connection is not active.
	 * @since 4.4.0
	 */
	public function assertActive()
	{
		if (!$this->getActive()) {
			throw new TDbException('dbconnection_connection_inactive');
		}
	}

	/**
	 * @param string $dsn
	 * @return ?string Driver name from dsn, or null if invalid or not found.
	 * @since 4.4.0
	 */
	protected function extractDriverFromDsn(string $dsn): ?string
	{
		if (strpos($dsn, ':') === false) {
			return null;
		}
		[$driver] = explode(':', $dsn, 2);
		return strtolower($driver);
	}
}
