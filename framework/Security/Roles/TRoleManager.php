<?php

/**
 * TRoleManager abstract class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\TApplication;
use Prado\TPropertyValue;
use Prado\Util\Traits\TInitializedTrait;
use Prado\Xml\TXmlDocument;
use Prado\Xml\TXmlElement;

/**
 * TRoleManager abstract class
 *
 * TRoleManager is the abstract base for all role-management modules in PRADO.
 * It is the authoritative source that {@see \Prado\Security\TUser} consults when
 * checking role membership.  Concrete storage is provided by one of the bundled
 * subclasses or by a custom implementation:
 *
 * | Class                        | Storage                                          |
 * |------------------------------|--------------------------------------------------|
 * | {@see TArrayRoleManager}     | In-memory PHP array (static lists)               |
 * | {@see TConfigRoleManager}    | From Configuration				                 |
 * | {@see TParameterRoleManager} | Application parameter (e.g. TDbParameterModule)  |
 * | {@see TDbRoleManager}        | Relational database via PDO                      |
 *
 * ## Role-data formats
 *
 * Wherever role data is accepted as a value — inline config, external file, or a
 * runtime call to {@see mergeRolesFromValue()} — it may be supplied as:
 *  - **A string** – comma-separated names: `'Admin, Editor, Author'`
 *  - **An array** – flat strings `['Admin', 'Editor']`, attribute arrays
 *    `[['name'=>'Admin'], ['name'=>'Editor']]`, or any mixture of both shapes
 *
 * ## Configuration channels (merged in order)
 *
 * 1. **Inline module configuration** – XML or PHP application config:
 *    ```xml
 *    <module id="roles" class="Prado\Security\TArrayRoleManager">
 *      <role name="Administrator" />
 *      <role name="Editor" />
 *    </module>
 *    ```
 *    PHP equivalent:
 *    ```php
 *    'roles' => [
 *        'class' => 'Prado\Security\TArrayRoleManager',
 *        'roles' => 'Administrator, Editor, Author',
 *    ]
 *    ```
 *
 * 2. **External file** – {@see setUserFile()} accepts a PRADO namespace path to
 *    an XML or PHP file in the same format.
 *
 * 3. **Subclass-specific source** – e.g. {@see TParameterRoleManager} reads an
 *    application parameter; {@see TDbRoleManager} reads a database table.
 *
 * ## Role names
 *
 * Role names are case-insensitive for all lookup operations; the first-seen
 * casing is the canonical form.  Leading/trailing whitespace is always stripped.
 *
 * ## Searching and paging
 *
 * {@see findRoles()} provides pattern-based search across five modes
 * (see the `SEARCH_*` constants) with offset/limit paging so that large role
 * sets — potentially hundreds of thousands in a database-backed subclass — never
 * need to be loaded entirely into memory.
 *
 * {@see getRolePage()} is a convenience wrapper for 1-based page navigation.
 *
 * The modes a concrete implementation supports are declared via
 * {@see getAvailableSearchModes()}.  Subclasses narrow the set by redefining
 * {@see BASE_SEARCH_MODES} and override {@see fetchRolesMatching()} to perform
 * the actual query efficiently.
 *
 * ## Subclassing
 *
 * The five abstract storage methods are the only ones a concrete subclass
 * **must** implement:
 *  - {@see addRole()}
 *  - {@see removeRole()}
 *  - {@see clearRoles()}
 *  - {@see countRolesMatching()}
 *  - {@see fetchRolesMatching()}
 *
 * {@see roleExists()} is already concrete in the base and delegates to
 * {@see countRolesMatching()} so subclasses get it for free.  Override it only
 * when a more efficient storage-level check is available.
 *
 * All hook methods intended for subclasses are grouped at the bottom of the
 * file.  Override {@see loadRolesOnInit()} to plug in additional role sources
 * during `init()`.  Override {@see filterRoles()} to post-process any result
 * set uniformly.
 *
 * The `dy*` tags below are PRADO behavior dynamic-event hooks implemented by
 * **attached behaviors**, not by this class.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 *
 * @method string[]                        dyRoles(string[] $roles)
 * @method int                             dyRoleCount(int $count)
 * @method bool                            dyRoleExists(bool $exists, string $role)
 * @method array{roles:string[],total:int} dyFindRoles(array $result, string $pattern, string $mode, int $offset, ?int $limit, bool $caseSensitive)
 * @method string[]                        dyAvailableSearchModes(string[] $modes)
 * @method string[]                        dyParseRolesFromValue(mixed $value)
 */
abstract class TRoleManager extends \Prado\TModule implements IRoleManager
{
	use TInitializedTrait;

	/**
	 * The search modes the storage executes. A subclass redeclares the constant
	 * to the modes its storage supports.
	 * @var string[]
	 */
	protected const BASE_SEARCH_MODES = [
		self::SEARCH_EXACT,
		self::SEARCH_PREFIX,
		self::SEARCH_SUFFIX,
		self::SEARCH_WILDCARD,
		self::SEARCH_REGEX,
	];

	/**
	 * Initializes the module. The configured roles are loaded through
	 * {@see loadRoleData()}, then the module is marked initialized, which locks
	 * its configuration properties.
	 * @param null|array|\Prado\Xml\TXmlElement $config the module configuration.
	 */
	public function init($config)
	{
		$this->loadRoleData($config);
		parent::init($config);
		$this->markInitialized();
	}

	/**
	 * Returns the search modes this manager executes. The list is
	 * {@see BASE_SEARCH_MODES} passed through the `dyAvailableSearchModes` behavior event.
	 * @return string[] the available `SEARCH_*` values.
	 */
	public function getAvailableSearchModes(): array
	{
		return $this->dyAvailableSearchModes(static::BASE_SEARCH_MODES);
	}

	// ── Abstract storage interface ────────────────────────────────────────────

	/**
	 * Adds a role to the backing store.
	 *
	 * If the role already exists (case-insensitive), this is a silent no-op.
	 * Implementations **must** call {@see normalizeRoleName()} on `$role` before
	 * storing it to guarantee consistent trimming and type validation.
	 *
	 * @param mixed $role canonical role name
	 * @throws \Prado\Exceptions\TInvalidDataValueException if `$role` is not a non-empty string
	 */
	abstract public function addRole($role): void;

	/**
	 * Removes a role from the backing store.
	 *
	 * If the role does not exist, returns `false` without error.
	 * Implementations **must** call {@see normalizeRoleName()} on `$role` before
	 * querying the store.
	 *
	 * @param mixed $role role name to remove (case-insensitive)
	 * @throws \Prado\Exceptions\TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool `true` if the role existed and was removed; `false` if not found
	 */
	abstract public function removeRole($role): bool;

	/**
	 * Removes every role from the backing store.
	 */
	abstract public function clearRoles(): void;

	/**
	 * Returns the count of roles matching the given pattern.
	 *
	 * @param string $pattern the search pattern
	 * @param string $mode one of the `SEARCH_*` constants
	 * @param int $options search options like case-sensitive matching
	 * @return int count of matching roles
	 */
	abstract protected function countRolesMatching(
		string $pattern,
		string $mode,
		int $options
	): int;

	/**
	 * Returns roles matching the given pattern with pagination.
	 *
	 * @param string $pattern the search pattern
	 * @param string $mode one of the `SEARCH_*` constants
	 * @param int $options search options like case-sensitive matching
	 * @param int $offset zero-based first result to return
	 * @param null|int $limit maximum results to return, null for all
	 * @return string[] list of matching role names
	 */
	abstract protected function fetchRolesMatching(
		string $pattern,
		string $mode,
		int $options,
		int $offset,
		?int $limit
	): array;

	// ── Public CRUD ──────────────────────────────────────

	/**
	 * Returns the full list of canonical role names.
	 *
	 * **Performance note**: this fetches every matching role from the backing
	 * store.  For large sets prefer {@see findRoles()} or {@see getRolePage()}.
	 *
	 * Behaviors may intercept the result via the `dyRoles` dynamic event.
	 *
	 * @return string[] list of canonical role names
	 */
	public function getRoles(): array
	{
		$roles = $this->fetchRolesMatching('*', self::SEARCH_WILDCARD, 0, 0, null);
		return $this->dyRoles($roles);
	}

	/**
	 * Returns the total number of roles in the backing store.
	 *
	 * Behaviors may adjust the value via the `dyRoleCount` dynamic event.
	 *
	 * @return int
	 */
	public function getRoleCount(): int
	{
		return $this->dyRoleCount($this->countRolesMatching('*', self::SEARCH_WILDCARD, 0));
	}

	/**
	 * Returns `true` when at least one role has been registered.
	 *
	 * @return bool
	 */
	public function hasRoles(): bool
	{
		return $this->getRoleCount() > 0;
	}

	/**
	 * Checks whether a role exists in the backing store (case-insensitive).
	 *
	 * The base implementation delegates to {@see countRolesMatching()} with
	 * `SEARCH_EXACT`, so subclasses only need to implement the storage primitive
	 * and the normalization and `dyRoleExists` behavior event are handled here.
	 *
	 * Override only when a more efficient storage-level check is available
	 * (e.g. `SELECT EXISTS(…)` in a database backend).  Overrides **must** still
	 * call {@see normalizeRoleName()} and pass the result through
	 * `$this->dyRoleExists($result, $normalizedRole)`.
	 *
	 * @param mixed $role role name to query
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return bool
	 */
	public function roleExists($role): bool
	{
		$role = $this->normalizeRoleName($role, 'roleExists');
		$exists = $this->countRolesMatching($role, self::SEARCH_EXACT, 0) > 0;
		return $this->dyRoleExists($exists, $role);
	}

	/**
	 * Merges additional roles parsed from `$value` into the existing set.
	 *
	 * Duplicate role names (case-insensitive) are silently ignored.
	 *
	 * Accepted formats: see the "Role-data formats" section in the class docblock.
	 *
	 * @param array|string $value role data in any accepted format
	 */
	public function mergeRolesFromValue($value): void
	{
		foreach ($this->parseRolesFromValue($value) as $role) {
			$this->addRole($role);
		}
	}

	// ── Search and paging ─────────────────────────────────────────────────────

	/**
	 * Finds roles matching a pattern, with optional offset/limit paging.
	 *
	 * ## Pattern semantics by mode
	 *
	 * | Mode              | Meaning                                                          |
	 * |-------------------|------------------------------------------------------------------|
	 * | `SEARCH_EXACT`    | Whole-name equality (case-folded unless `OPTION_CASE_SENSITIVE` is set in `$options`).       |
	 * | `SEARCH_PREFIX`   | Name begins with the pattern.                                    |
	 * | `SEARCH_SUFFIX`   | Name ends with the pattern.                                      |
	 * | `SEARCH_WILDCARD` | `*` = any chars, `_` = single char; anchored at both ends.      |
	 * | `SEARCH_REGEX`    | PCRE regex **without** delimiters.  Prepend `(?i)` for CI match. |
	 *
	 * ## Return value
	 *
	 * ```php
	 * [
	 *   'roles' => ['Admin', 'Author'],   // the page of matched names
	 *   'total' => 42,                    // full match count (ignores paging)
	 * ]
	 * ```
	 *
	 * ## Examples
	 *
	 * ```php
	 * // First 20 roles whose names start with "content":
	 * $result = $mgr->findRoles('content', TRoleManager::SEARCH_PREFIX, 0, 20);
	 *
	 * // All roles whose names end with "_admin":
	 * $result = $mgr->findRoles('*_admin', TRoleManager::SEARCH_WILDCARD);
	 *
	 * // All roles, no paging:
	 * $result = $mgr->findRoles('*', TRoleManager::SEARCH_WILDCARD, 0, null);
	 * ```
	 *
	 * @param string   $pattern       the search string (semantics depend on `$mode`)
	 * @param string   $mode          one of the `SEARCH_*` constants; defaults to `SEARCH_WILDCARD`
	 * @param int      $offset        zero-based first result to return; defaults to `0`
	 * @param null|int $limit         maximum results to return; `null` returns all matches
	 * @param int      $options       search options; like case-sensitive matching
	 * @throws TInvalidDataValueException if `$mode` is unavailable, or `$offset`/`$limit` are negative
	 * @return array{roles: string[], total: int}
	 */
	public function findRoles(
		string $pattern,
		string $mode = self::SEARCH_WILDCARD,
		int $offset = 0,
		?int $limit = null,
		int $options = 0
	): array {
		$this->validateSearchParams($mode, $offset, $limit);

		$total = $this->countRolesMatching($pattern, $mode, $options);

		$roles = $this->fetchRolesMatching($pattern, $mode, $options, $offset, $limit);

		return ['roles' => $roles, 'total' => $total];
	}

	/**
	 * Returns one page of roles together with pagination metadata.
	 *
	 * ```php
	 * $page = $mgr->getRolePage(2, 25, 'admin*', TRoleManager::SEARCH_WILDCARD);
	 * // $page['roles']     → names on page 2
	 * // $page['total']     → total match count
	 * // $page['page']      → 2
	 * // $page['pageSize']  → 25
	 * // $page['pageCount'] → ceil(total / 25)
	 * ```
	 *
	 * @param int      $page          1-based page number; clamped to `1` if smaller
	 * @param int      $pageSize      roles per page; clamped to `1` if smaller
	 * @param string   $pattern       search pattern; defaults to `'*'` (all roles)
	 * @param string   $mode          search mode; defaults to `SEARCH_WILDCARD`
	 * @param int      $options       search options; like case-sensitive matching
	 * @return array{roles: string[], total: int, page: int, pageSize: int, pageCount: int}
	 */
	public function getRolePage(
		int $page = 1,
		int $pageSize = 50,
		string $pattern = '*',
		string $mode = self::SEARCH_WILDCARD,
		int $options = 0
	): array {
		$page = max(1, $page);
		$pageSize = max(1, $pageSize);
		$offset = ($page - 1) * $pageSize;

		$result = $this->findRoles($pattern, $mode, $offset, $pageSize, $options);
		$result['page'] = $page;
		$result['pageSize'] = $pageSize;
		$result['pageCount'] = (int) ceil($result['total'] / $pageSize);

		return $result;
	}

	/**
	 * Tests whether a single role name matches a pattern under the given mode.
	 *
	 * Useful for quick membership tests without building a result set.
	 *
	 * @param string $role          the role name to test
	 * @param string $pattern       the search pattern
	 * @param string $mode          search mode; defaults to `SEARCH_EXACT`
	 * @param int    $option       search options like case-sensitive matching
	 * @throws TInvalidDataValueException when `$mode` is not a `SEARCH_*` constant
	 * @return bool
	 */
	public function roleMatchesPattern(
		string $role,
		string $pattern,
		string $mode = self::SEARCH_EXACT,
		int $option = 0
	): bool {
		if (!in_array($mode, self::BASE_SEARCH_MODES, true)) {
			throw new TInvalidDataValueException('rolemanager_search_mode_unavailable', $mode);
		}
		return $this->applySingleMatch($role, $pattern, $mode, $option);
	}


	// ── Protected helpers ─────────────────────────────────────────────────────

	/**
	 * Normalizes and validates a role name argument supplied to a public method.
	 *
	 * Made `protected` so concrete storage implementations in subclasses can call
	 * it directly in their `addRole()` and `removeRole()` bodies.
	 *
	 * @param mixed  $role       the raw value passed by the caller
	 * @param string $callerName method name used in the exception message
	 * @throws TInvalidDataValueException if `$role` is not a non-empty string
	 * @return string the trimmed, non-empty role name
	 */
	protected function normalizeRoleName($role, string $callerName): string
	{
		if (!is_string($role) || ($role = trim($role)) === '') {
			throw new TInvalidDataValueException('rolemanager_role_name_invalid', $callerName);
		}
		return $role;
	}

	/**
	 * {@inheritdoc}
	 *
	 * Returns the key used in PRADO's message catalogue for the exception thrown
	 * by {@see assertUninitialized()} when a configuration property is mutated after
	 * initialization.
	 */
	protected function getIsInitializedExceptionKey(): string
	{
		return 'rolemanager_property_unchangeable';
	}

	/**
	 * Validates the parameters passed to {@see findRoles()}.
	 *
	 * @param string $mode
	 * @param int $offset
	 * @param ?int $limit
	 * @throws TInvalidDataValueException on invalid mode, negative offset, or negative limit
	 */
	private function validateSearchParams(string $mode, int $offset, ?int $limit): void
	{
		if (!in_array($mode, $this->getAvailableSearchModes(), true)) {
			throw new TInvalidDataValueException('rolemanager_search_mode_unavailable', $mode);
		}
		if ($offset < 0) {
			throw new TInvalidDataValueException('rolemanager_search_offset_negative', $offset);
		}
		if ($limit !== null && $limit < 0) {
			throw new TInvalidDataValueException('rolemanager_search_limit_negative', $limit);
		}
	}

	// ═════════════════════════════════════════════════════════════════════════
	// Subclass override hooks (grouped)
	// ═════════════════════════════════════════════════════════════════════════

	/**
	 * Template-method hook called at the start of {@see init()} to load roles
	 * from all configured sources into the backing store.
	 *
	 * **Subclass contract**:
	 *  - Work that must run *before* seeding (e.g. creating a DB table) should
	 *    go before the parent call.
	 *  - Additional sources (e.g. an application parameter) should be merged
	 *    after the parent call.
	 *  - Do not call {@see markInitialized()}
	 *
	 * @param null|array|TXmlElement $config module configuration passed to `init()`
	 */
	protected function loadRoleData($config): void
	{
	}

	/**
	 * Post-processes a page of role names before it is returned to the caller.
	 *
	 * Override to sort, decorate, or censor result sets uniformly across all
	 * retrieval operations.  The base implementation returns the array unchanged.
	 *
	 * @param string[] $roles the raw result page
	 * @param string $role
	 * @param string $pattern
	 * @param string $mode
	 * @param int $option
	 * @return string[] the processed result page
	 */
	protected function filterRoles(array $roles, string $role, string $pattern, string $mode, int $option): array
	{
		return $roles;
	}

	/**
	 * Tests whether a single role name matches a pattern under the given mode.
	 *
	 * Override to customise matching logic without touching {@see applySearchFilter()}.
	 *
	 * @param string $role          candidate role name
	 * @param string $pattern       the search pattern
	 * @param string $mode          one of the `SEARCH_*` constants
	 * @param int    $option        whether matching is case-sensitive
	 * @return bool `true` when the role name matches the pattern
	 */
	protected function applySingleMatch(string $role, string $pattern, string $mode, int $option): bool
	{
		$caseSensitive = ($option & self::OPTION_CASE_SENSITIVE) !== 0;
		switch ($mode) {
			case self::SEARCH_EXACT:
				return $caseSensitive
					? $role === $pattern
					: strcasecmp($role, $pattern) === 0;

			case self::SEARCH_PREFIX:
				$len = strlen($pattern);
				if ($len === 0) {
					return true;
				}
				return $caseSensitive
					? strncmp($role, $pattern, $len) === 0
					: strncasecmp($role, $pattern, $len) === 0;

			case self::SEARCH_SUFFIX:
				$len = strlen($pattern);
				if ($len === 0) {
					return true;
				}
				return $caseSensitive
					? substr_compare($role, $pattern, -$len) === 0
					: substr_compare($role, $pattern, -$len, $len, true) === 0;

			case self::SEARCH_WILDCARD:
				return (bool) preg_match($this->wildcardToRegex($pattern, $caseSensitive), $role);

			case self::SEARCH_REGEX:
				$flags = $caseSensitive ? '' : 'i';
				$result = @preg_match('/' . $pattern . '/' . $flags, $role);
				return $result === 1;

			default:
				return false;
		}
	}

	/**
	 * Translates a wildcard pattern to a PCRE regular expression.
	 *
	 * Wildcard semantics:
	 *  - `*` matches zero or more of any character.
	 *  - `_` matches exactly one of any character.
	 *
	 * The pattern is anchored at both ends so `'admin'` only matches the exact
	 * string "admin".  Use `'*admin*'` to match substrings.
	 *
	 * Override to change wildcard characters or anchoring behaviour.
	 *
	 * @param string $pattern       the wildcard pattern
	 * @param bool   $caseSensitive whether the resulting regex is case-sensitive
	 * @return string a PCRE pattern string including delimiters and flags
	 */
	protected function wildcardToRegex(string $pattern, bool $caseSensitive): string
	{
		$escaped = str_replace(['*', '_'], ['~~~~STAR~~~~', '~~~~UNDER~~~~'], $pattern);
		$escaped = preg_quote($escaped, '/');
		$escaped = str_replace(['~~~~STAR~~~~', '~~~~UNDER~~~~'], ['.*', '.'], $escaped);
		$flags = $caseSensitive ? '' : 'i';
		return '/^' . $escaped . '$/' . $flags;
	}

	/**
	 * Converts a raw role value (string or array) into a flat array of trimmed,
	 * non-empty role-name strings.
	 *
	 * Accepted shapes:
	 *  - `'Admin, Editor, Author'`               – comma-separated string
	 *  - `['Admin', 'Editor', 'Author']`          – flat string array
	 *  - `[['name'=>'Admin'], ['name'=>'Editor']]` – attribute arrays (from XML)
	 *  - Mixed combinations of the two array forms
	 *
	 * Invalid array elements are silently skipped.  Subclasses may override to
	 * support additional input formats.
	 *
	 * @param mixed $value raw role input
	 * @return string[] ordered list of parsed, trimmed role names
	 */
	protected function parseRolesFromValue($value): array
	{
		if (is_string($value)) {
			return array_values(
				array_filter(array_map('trim', explode(',', $value)), fn ($role) => $role !== '')
			);
		}

		if (!is_array($value)) {
			return [];
		}

		$roles = [];
		foreach ($value as $item) {
			if (is_string($item) && ($item = trim($item)) !== '') {
				$roles[] = $item;
			} elseif (
				is_array($item)
				&& isset($item['name'])
				&& is_string($item['name'])
				&& ($name = trim($item['name'])) !== ''
			) {
				$roles[] = $name;
			}
			// Silently skip other types.
		}
		return $roles;
	}
}
