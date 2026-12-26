<?php

/**
 * TDbRoleManager class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Exception;
use PDO;
use Prado\Data\DataGateway\TSqlCriteria;
use Prado\Data\DataGateway\TTableGateway;
use Prado\Data\TDbPropertiesTrait;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\TPropertyValue;

/**
 * TDbRoleManager class
 *
 * TDbRoleManager persists the role list in a database table, making it suitable
 * for applications with large or dynamically changing role sets — potentially
 * hundreds of thousands of entries — where loading everything into memory is
 * not practical.
 *
 * Count and fetch operations are pushed entirely to SQL (`SELECT COUNT(*)` /
 * `SELECT … LIMIT … OFFSET …`), so {@see getRoleCount()}, {@see findRoles()},
 * and {@see getRolePage()} are efficient regardless of set size.
 *
 * ## Database schema
 *
 * The default table looks like:
 * ```sql
 * CREATE TABLE roles (
 *     role_id   INTEGER PRIMARY KEY AUTO_INCREMENT,
 *     role_name VARCHAR(128) NOT NULL
 * );
 * CREATE UNIQUE INDEX roles_uq ON roles (role_name);
 * ```
 *
 * All names are configurable (see property accessors).  If the table does not
 * exist and {@see getAutoCreateTable()} is `true` (the default), it is created
 * automatically on the first request.
 *
 * ## Configuration example
 *
 * ```xml
 * <module id="roles" class="Prado\Security\TDbRoleManager"
 *     ConnectionID="DB"
 *     TableName="app_roles"
 *     RoleField="role_name" />
 * ```
 *
 * Inline `<role>` elements and an external file ({@see setUserFile}) are fully
 * supported: the base class loads them during init and calls {@see addRole()},
 * which inserts them into the database (duplicates are silently ignored).
 *
 * ## Search-mode availability
 *
 * `SEARCH_REGEX` is excluded from {@see BASE_SEARCH_MODES} because regex support
 * is not uniform across database drivers (MySQL uses `REGEXP`/`RLIKE`,
 * PostgreSQL uses `~`/`~*`, SQLite requires a user-defined function).  Subclasses
 * may re-add it after implementing driver-specific SQL.
 *
 * ## Case sensitivity in SQL
 *
 * All case-insensitive operations wrap the column in `LOWER()` and also lower-
 * case the bound value in PHP.  This is portable across MySQL, PostgreSQL, and
 * SQLite without relying on collation settings.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TDbRoleManager extends TRoleManager
{
	use TDbPropertiesTrait;

	/**
	 * Regex is excluded: its SQL equivalent varies significantly across drivers.
	 * Subclasses may restore it after providing a driver-aware implementation.
	 *
	 * @var string[]
	 */
	protected const BASE_SEARCH_MODES = [
		self::SEARCH_EXACT,
		self::SEARCH_PREFIX,
		self::SEARCH_SUFFIX,
		self::SEARCH_WILDCARD,
	];

	// ── State ─────────────────────────────────────────────────────────────────

	/** @var string database table that stores role names */
	private string $_tableName = 'roles';

	/** @var string column within the table that holds the role name */
	private string $_roleField = 'role_name';

	/** @var bool whether to create the table automatically when absent */
	private bool $_autoCreate = true;

	/** @var bool whether ensureTable() has already run this request */
	private bool $_tableEnsured = false;

	/** @var null|TTableGateway cached table gateway instance */
	private ?TTableGateway $_gateway = null;

	// ── Lifecycle ─────────────────────────────────────────────────────────────

	/**
	 * Ensures the backing table exists, delegates to the parent (which loads
	 * any inline config and optional file), then marks the module as initialized.
	 *
	 * The table is ensured *before* the parent loads data so that inline or
	 * file-sourced {@see addRole()} calls can immediately INSERT into it.
	 *
	 * @param mixed $config module configuration
	 */
	public function init($config): void
	{
		$this->ensureTable();
		parent::init($config);
		$this->markInitialized();
	}

	// ── Storage contract ──────────────────────────────────────────────────────

	/**
	 * Returns all role names from the database, ordered alphabetically.
	 *
	 * **Performance warning**: this issues a full table scan.  For large role
	 * sets prefer {@see getRolePage()} to retrieve a bounded page at a time.
	 *
	 * @return string[] list of canonical role names
	 */
	public function getRoles(): array
	{
		$gateway = $this->getTableGateway();
		$criteria = new TSqlCriteria();
		$criteria->setOrdersBy([$this->_roleField => 'asc']);
		$reader = $gateway->findAll($criteria);
		$roles = array_column($reader->readAll(), $this->_roleField);
		return $this->dyRoles($roles);
	}

	/**
	 * Checks whether a role exists in the database (case-insensitive).
	 *
	 * @param string $role role name to check
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool
	 */
	public function roleExists($role): bool
	{
		$role = $this->normalizeRoleName($role, 'roleExists');
		$gateway = $this->getTableGateway();
		$criteria = new TSqlCriteria("LOWER({$this->_roleField}) = :role", [':role' => strtolower($role)]);
		$exists = $gateway->count($criteria) > 0;
		return $this->dyRoleExists($exists, $role);
	}

	/**
	 * Inserts a role into the database.  Duplicate roles (case-insensitive) are
	 * silently ignored using driver-appropriate conflict handling.
	 *
	 * @param string $role canonical role name
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 */
	public function addRole($role): void
	{
		$role = $this->normalizeRoleName($role, 'addRole');
		if ($this->countRolesMatching($role, self::SEARCH_EXACT, 0) > 0) {
			return;
		}
		$command = $this->getDbConnection()->createCommand(
			"INSERT INTO {$this->_tableName} ({$this->_roleField}) VALUES (:role)"
		);
		$command->bindValue(':role', $role);
		$command->execute();
	}

	/**
	 * Deletes a role from the database.  Returns `true` if it existed.
	 *
	 * @param string $role role name to remove (case-insensitive)
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool whether the role was present before removal
	 */
	public function removeRole($role): bool
	{
		$role = $this->normalizeRoleName($role, 'removeRole');
		$existed = $this->roleExists($role);
		if (!$existed) {
			return false;
		}
		$gateway = $this->getTableGateway();
		$criteria = new TSqlCriteria("LOWER({$this->_roleField}) = :role", [':role' => strtolower($role)]);
		$gateway->deleteAll($criteria);
		return true;
	}

	/**
	 * Deletes every row from the role table.
	 */
	public function clearRoles(): void
	{
		$gateway = $this->getTableGateway();
		$gateway->deleteAll('1=1');
	}

	// ── Search storage hooks ──────────────────────────────────────────────────

	/**
	 * Issues a `SELECT COUNT(*)` against the role table, making this O(1) for
	 * indexed columns regardless of how many roles are stored.
	 *
	 * @param string $pattern       search pattern
	 * @param string $mode          one of the `SEARCH_*` constants
	 * @param int   $options       search options; like case-sensitive matching
	 * @return int
	 */
	protected function countRolesMatching(string $pattern, string $mode, int $options): int
	{
		$caseSensitive = ($options & self::OPTION_CASE_SENSITIVE) !== 0;
		[$where, $value] = $this->buildSearchCondition($pattern, $mode, $caseSensitive);
		$gateway = $this->getTableGateway();
		$criteria = new TSqlCriteria($where, [':pattern' => $value]);
		return $gateway->count($criteria);
	}

	/**
	 * Issues a `SELECT … LIMIT … OFFSET …` so only the requested page is
	 * transferred from the database, regardless of total set size.
	 *
	 * @param string   $pattern       search pattern
	 * @param string   $mode          one of the `SEARCH_*` constants
	 * @param int      $options       search options; like case-sensitive matching
	 * @param int      $offset        zero-based index of the first result
	 * @param null|int $limit         max results; `null` means no limit
	 * @return string[] matched canonical role names for the requested page
	 */
	protected function fetchRolesMatching(
		string $pattern,
		string $mode,
		int $options,
		int $offset,
		?int $limit
	): array {
		$caseSensitive = ($options & self::OPTION_CASE_SENSITIVE) !== 0;
		[$where, $value] = $this->buildSearchCondition($pattern, $mode, $caseSensitive);
		$gateway = $this->getTableGateway();

		$criteria = new TSqlCriteria($where, [':pattern' => $value]);
		$criteria->setOrdersBy([$this->_roleField => ($options & self::OPTION_DESC_ORDER) !== 0 ? 'desc' : 'asc']);
		if ($limit !== null) {
			$criteria->setLimit($limit);
			$criteria->setOffset($offset);
		} elseif ($offset > 0) {
			$criteria->setOffset($offset);
		}

		$reader = $gateway->findAll($criteria);
		return array_column($reader->readAll(), $this->_roleField);
	}

	// ── Database management ───────────────────────────────────────────────────

	/**
	 * Verifies the role table exists.  If it does not exist and
	 * {@see getAutoCreateTable()} is `true`, creates it.
	 *
	 * @throws TConfigurationException if the table is absent and auto-create is off
	 */
	protected function ensureTable(): void
	{
		if ($this->_tableEnsured) {
			return;
		}
		$this->_tableEnsured = true;
		$db = $this->getDbConnection();
		try {
			$db->createCommand("SELECT * FROM {$this->_tableName} WHERE 0=1")->query()->close();
		} catch (Exception $e) {
			if ($this->_autoCreate) {
				$this->createDbTable();
			} else {
				throw new TConfigurationException('dbrolemanager_table_nonexistent', $this->_tableName);
			}
		}
	}

	/**
	 * Creates the role table and its unique index.
	 *
	 * Schema:
	 * ```sql
	 * CREATE TABLE roles (
	 *     role_id   <auto-increment PK>,
	 *     role_name VARCHAR(128) NOT NULL
	 * );
	 * CREATE UNIQUE INDEX roles_uq ON roles (role_name);
	 * ```
	 */
	protected function createDbTable(): void
	{
		$db = $this->getDbConnection();
		$driver = $db->getDriverName();

		switch ($driver) {
			case 'sqlite':
				$pkDef = 'INTEGER PRIMARY KEY AUTOINCREMENT';
				break;
			case 'pgsql':
			case 'postgresql':
				$pkDef = 'SERIAL PRIMARY KEY';
				break;
			default: // MySQL / MariaDB
				$pkDef = 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
				break;
		}

		$db->createCommand(
			"CREATE TABLE {$this->_tableName} (
				role_id   {$pkDef},
				{$this->_roleField} VARCHAR(128) NOT NULL
			)"
		)->execute();

		$db->createCommand(
			"CREATE UNIQUE INDEX {$this->_tableName}_uq ON {$this->_tableName} ({$this->_roleField})"
		)->execute();
	}

	// ── Private search helpers ────────────────────────────────────────────────

	/**
	 * Builds the SQL WHERE fragment and the bound parameter value for a search.
	 *
	 * Returns `[whereClause, boundValue]` where `whereClause` contains a single
	 * `:pattern` placeholder.
	 *
	 * Case-insensitive searches wrap the column in `LOWER()` and lower-case the
	 * value in PHP, which is portable across MySQL, PostgreSQL, and SQLite.
	 *
	 * @param string $pattern       the caller-supplied pattern
	 * @param string $mode          one of the `SEARCH_*` constants
	 * @param bool   $caseSensitive whether the comparison is case-sensitive
	 * @return array{0: string, 1: string} [whereClause, boundValue]
	 */
	private function buildSearchCondition(string $pattern, string $mode, bool $caseSensitive): array
	{
		$field = $caseSensitive
			? $this->_roleField
			: "LOWER({$this->_roleField})";

		switch ($mode) {
			case self::SEARCH_EXACT:
				$value = $caseSensitive ? $pattern : strtolower($pattern);
				return ["{$field} = :pattern", $value];

			case self::SEARCH_PREFIX:
				$value = $this->escapeLikeValue($caseSensitive ? $pattern : strtolower($pattern)) . '%';
				return ["{$field} LIKE :pattern ESCAPE '!'", $value];

			case self::SEARCH_SUFFIX:
				$value = '%' . $this->escapeLikeValue($caseSensitive ? $pattern : strtolower($pattern));
				return ["{$field} LIKE :pattern ESCAPE '!'", $value];

			case self::SEARCH_WILDCARD:
				$value = $this->wildcardToSqlLike($caseSensitive ? $pattern : strtolower($pattern));
				return ["{$field} LIKE :pattern ESCAPE '!'", $value];

			default:
				// Unsupported mode — return a condition that matches nothing.
				return ['1 = 0', ''];
		}
	}

	/**
	 * Converts a wildcard pattern (`*` / `_`) to a SQL LIKE pattern (`%` / `_`).
	 *
	 * Literal `%` and `\` characters in the input are escaped so they do not
	 * take on their LIKE special meanings.  Our `_` wildcard maps directly to
	 * SQL's `_` (both mean "exactly one character"), so no substitution is needed.
	 * Our `*` maps to SQL's `%`.
	 *
	 * @param string $pattern the (already case-folded) wildcard pattern
	 * @return string a SQL LIKE expression value
	 */
	private function wildcardToSqlLike(string $pattern): string
	{
		// Escape the escape character and '%', which are literal in the wildcard syntax.
		$escaped = str_replace(['!', '%'], ['!!', '!%'], $pattern);
		// Convert our wildcard '*' to SQL's '%'.
		// '_' is intentionally left as-is: it means the same in both systems.
		return str_replace('*', '%', $escaped);
	}

	/**
	 * Escapes a literal string value for safe use as a SQL LIKE operand.
	 *
	 * Escapes `\`, `%`, and `_` so they are treated as literal characters
	 * and not as LIKE metacharacters.
	 *
	 * @param string $value the literal string to escape
	 * @return string the escaped value, ready to embed in a LIKE pattern
	 */
	private function escapeLikeValue(string $value): string
	{
		return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
	}

	/**
	 * Returns a cached TTableGateway instance for the role table.
	 *
	 * @return TTableGateway
	 */
	private function getTableGateway(): TTableGateway
	{
		if ($this->_gateway === null) {
			$this->_gateway = new TTableGateway($this->_tableName, $this->getDbConnection());
		}
		return $this->_gateway;
	}

	// ── Property accessors ────────────────────────────────────────────────────

	/**
	 * @return string the role-table name (default `'roles'`)
	 */
	public function getTableName(): string
	{
		return $this->_tableName;
	}

	/**
	 * @param string $value the role-table name
	 * @throws TInvalidOperationException if the module is already initialized
	 */
	public function setTableName($value): void
	{
		$this->assertUninitialized('TableName');
		$this->_tableName = TPropertyValue::ensureString($value);
	}

	/**
	 * @return string the role-name column name (default `'role_name'`)
	 */
	public function getRoleField(): string
	{
		return $this->_roleField;
	}

	/**
	 * @param string $value the role-name column name
	 * @throws TInvalidOperationException if the module is already initialized
	 */
	public function setRoleField($value): void
	{
		$this->assertUninitialized('RoleField');
		$this->_roleField = TPropertyValue::ensureString($value);
	}

	/**
	 * @return bool whether the table is created automatically when absent (default `true`)
	 */
	public function getAutoCreateTable(): bool
	{
		return $this->_autoCreate;
	}

	/**
	 * @param bool $value whether to auto-create the table when absent
	 */
	public function setAutoCreateTable($value): void
	{
		$this->_autoCreate = TPropertyValue::ensureBoolean($value);
	}

	// ── Subclass hooks ────────────────────────────────────────────────────────

	/**
	 * Returns the message-catalogue key used when a setter is called after init.
	 *
	 * @return string
	 */
	protected function getIsInitializedExceptionKey(): string
	{
		return 'dbrolemanager_property_unchangeable';
	}
}
