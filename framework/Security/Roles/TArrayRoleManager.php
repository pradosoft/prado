<?php

/**
 * TArrayRoleManager class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

/**
 * TArrayRoleManager class
 *
 * TArrayRoleManager is the standard in-memory role manager.  It stores the
 * complete role list as a PHP array keyed by lower-cased name, giving O(1)
 * existence checks and preserving the first-seen casing as the canonical form.
 *
 * Roles reach the manager through the two channels provided by the base class:
 *
 * 1. **Inline module configuration**:
 *    ```xml
 *    <module id="roles" class="Prado\Security\TArrayRoleManager">
 *      <role name="Administrator" />
 *      <role name="Editor" />
 *    </module>
 *    ```
 *    PHP equivalent:
 *    ```php
 *    'roles' => [
 *        'class'      => 'Prado\Security\TArrayRoleManager',
 *        'properties' => ['UserFile' => 'Application.config.roles'],
 *        'roles'      => 'Administrator, Editor, Author',
 *    ]
 *    ```
 *
 * 2. **External file** – {@see TRoleManager::setUserFile()} accepts a PRADO
 *    namespace path to an XML or PHP file in the same role-list format.
 *
 * For roles stored in an application parameter or a database, use
 * {@see TParameterRoleManager} or {@see TDbRoleManager} respectively.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @method dyRoleExists(bool $exists, string $role)
 * @method dyRoles(array $roles)
 * @since 4.4.0
 */
abstract class TArrayRoleManager extends TRoleManager
{
	/**
	 * Role storage: `lowercase_name => canonical_name`.
	 * @var array<string, string>
	 */
	private array $_roles = [];

	// ── Storage interface implementation ──────────────────────────────────────

	/**
	 * {@inheritdoc}
	 */
	public function addRole($role): void
	{
		$role = $this->normalizeRoleName($role, 'addRole');
		$key = strtolower($role);
		if (!isset($this->_roles[$key])) {
			$this->_roles[$key] = $role;
			natcasesort($this->_roles);
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * O(1) via the lower-cased key index.
	 *
	 * @return bool `true` if the role was found and removed
	 */
	public function removeRole($role): bool
	{
		$role = $this->normalizeRoleName($role, 'removeRole');
		$key = strtolower($role);
		if (!isset($this->_roles[$key])) {
			return false;
		}
		unset($this->_roles[$key]);
		return true;
	}

	/**
	 * {@inheritdoc}
	 *
	 * Resets the in-memory array to empty in O(1).
	 */
	public function clearRoles(): void
	{
		$this->_roles = [];
	}

	/**
	 * {@inheritdoc}
	 *
	 * O(n) scan filtered by {@see applySearchFilter()}.  For the common
	 * `SEARCH_WILDCARD` / `'*'` call from {@see getRoleCount()}, this is
	 * equivalent to `count($this->_roles)`.
	 */
	protected function countRolesMatching(string $pattern, string $mode, int $options): int
	{
		$roles = array_values($this->getDirectRoles());
		// Short-circuit: wildcard '*' matches everything without scanning.
		if ($mode === self::SEARCH_WILDCARD && $pattern === '*') {
			return count($roles);
		}
		return count($this->applySearchFilter($roles, $pattern, $mode, $options));
	}

	/**
	 * {@inheritdoc}
	 *
	 * Filters the in-memory array then applies offset/limit slicing.
	 */
	protected function fetchRolesMatching(
		string $pattern,
		string $mode,
		int $options,
		int $offset,
		?int $limit
	): array {
		return $this->pageRoles(array_values($this->getDirectRoles()), $pattern, $mode, $options, $offset, $limit);
	}

	/**
	 * Filters, orders, and pages a sorted role list for {@see fetchRolesMatching()}.
	 * {@see OPTION_DESC_ORDER} reverses the order before the page is cut.
	 * @param string[] $roles the role names in ascending order.
	 * @param string $pattern the search string.
	 * @param string $mode one of the `SEARCH_*` constants.
	 * @param int $options the search options.
	 * @param int $offset the zero-based first result.
	 * @param ?int $limit the maximum number of results, `null` for all.
	 * @return string[] the page of matched role names.
	 */
	protected function pageRoles(array $roles, string $pattern, string $mode, int $options, int $offset, ?int $limit): array
	{
		// Short-circuit: wildcard '*' yields the full list.
		if ($mode !== self::SEARCH_WILDCARD || $pattern !== '*') {
			$roles = $this->applySearchFilter($roles, $pattern, $mode, $options);
		}
		if (($options & self::OPTION_DESC_ORDER) !== 0) {
			$roles = array_reverse($roles);
		}
		return array_slice($roles, $offset, $limit);
	}

	// ── Parent Overrides ──────────────────────────────────────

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
	 * @return bool
	 */
	public function roleExists($role): bool
	{
		$role = $this->normalizeRoleName($role, 'roleExists');
		$key = strtolower($role);
		return $this->dyRoleExists(isset($this->_roles[$key]), $role);
	}


	// ── Storage interface implementation ──────────────────────────────────────

	/**
	 * Returns the unfiltered full list of canonical role names.
	 *
	 * @return string[] list of canonical role names
	 */
	protected function getDirectRoles(): array
	{
		return $this->_roles;
	}

	/**
	 * Filters a flat array of role names to those matching the given pattern,
	 * preserving order.
	 *
	 * Provided for in-memory implementations.  Database-backed subclasses that
	 * override both {@see countRolesMatching()} and {@see fetchRolesMatching()}
	 * do not need this method.
	 *
	 * @param string[] $roles         the full candidate set
	 * @param string   $pattern       the search pattern
	 * @param string   $mode          one of the `SEARCH_*` constants
	 * @param int      $options       search options
	 * @return string[] roles that matched the pattern
	 */
	protected function applySearchFilter(?array $roles, string $pattern, string $mode, int $options): array
	{
		if (empty($roles)) {
			return [];
		}
		return array_values(
			array_filter($roles, fn ($r) => $this->applySingleMatch($r, $pattern, $mode, $options))
		);
	}
}
