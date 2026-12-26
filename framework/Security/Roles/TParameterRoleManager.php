<?php

/**
 * TParameterRoleManager class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Prado\Exceptions\TInvalidOperationException;
use Prado\TPropertyValue;

/**
 * TParameterRoleManager class
 *
 * TParameterRoleManager extends {@see TArrayRoleManager} with a third loading
 * channel: an **application parameter**.  At the end of {@see init()} the module
 * reads the parameter identified by {@see getRolesParameterKey()} and merges the
 * roles it contains into the in-memory array that was already populated by any
 * inline config or external file.
 *
 * This makes TParameterRoleManager the natural pairing for
 * `TDbParameterModule`: store a comma-separated role list (or a PHP array) in
 * the database parameter table and point TParameterRoleManager at its key —
 * no schema changes needed.
 *
 * ## Loading order
 *
 * 1. Inline module configuration (handled by {@see TRoleManager::init()}).
 * 2. External file (handled by {@see TRoleManager::init()}).
 * 3. **Application parameter** (handled here, after parent init completes).
 *
 * Because `mergeRolesFromValue()` does not consult the initialized flag,
 * parameter loading can safely occur after {@see markInitialized()} has been
 * called by the parent.
 *
 * ## Accepted parameter value formats
 *
 * The application parameter identified by {@see getRolesParameterKey()} may hold:
 *  - A comma-separated string: `'Admin, Editor, Author'`
 *  - A flat string array: `['Admin', 'Editor', 'Author']`
 *  - An attribute array: `[['name'=>'Admin'], ['name'=>'Editor']]`
 *  - Any mixture of the last two shapes
 *
 * ## Configuration example
 *
 * ```xml
 * <module id="dbparams" class="Prado\Util\TDbParameterModule" ConnectionID="DB" />
 *
 * <module id="roles" class="Prado\Security\TParameterRoleManager"
 *     RolesParameterKey="app.roles">
 *   <!-- fallback roles loaded even when the parameter is absent: -->
 *   <role name="Guest" />
 * </module>
 * ```
 *
 * The database would contain a row with `param_key = 'app.roles'` and
 * `param_value` set to (e.g.) `'Administrator, Editor, Author'`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TParameterRoleManager extends TArrayRoleManager
{
	/** @var array parameter roles */
	private $_parameterRoles = [];

	/**
	 * Application-parameter key whose value holds additional role definitions.
	 * `null` when this loading channel is disabled.
	 *
	 * @var null|string
	 */
	private ?string $_rolesParameterKey = null;

	// ── Storage interface implementation ──────────────────────────────────────

	/**
	 * {@inheritdoc}
	 */
	public function addRole($role): void
	{
		if (!parent::getIsInitialized()) {
			parent::addRole($role);
		} else {
			$role = $this->normalizeRoleName($role, 'addRole');
			$key = strtolower($role);
			if (!isset($this->_parameterRoles[$key]) && !isset($this->getDirectRoles()[$key])) {
				$this->_parameterRoles[$key] = $role;
				natcasesort($this->_parameterRoles);
			}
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
		$return = parent::removeRole($role);

		$role = $this->normalizeRoleName($role, 'removeRole');
		$key = strtolower($role);
		if (!isset($this->_parameterRoles[$key])) {
			return $return;
		}
		unset($this->_parameterRoles[$key]);
		return true;
	}

	/**
	 * {@inheritdoc}
	 *
	 * Checks both parent roles (via countRolesMatching) and parameter roles.
	 *
	 * @param mixed $role role name to query
	 * @return bool
	 */
	public function roleExists($role): bool
	{
		$role = $this->normalizeRoleName($role, 'roleExists');
		$key = strtolower($role);
		$existsInParameterRoles = isset($this->_parameterRoles[$key]);
		if ($existsInParameterRoles) {
			return $this->dyRoleExists(true, $role);
		}
		return parent::roleExists($role);
	}

	/**
	 * {@inheritdoc}
	 *
	 * Resets the in-memory array to empty in O(1).
	 */
	public function clearRoles(): void
	{
		parent::clearRoles();
		$this->_parameterRoles = [];
	}


	/**
	 * {@inheritdoc}
	 *
	 * O(n) scan filtered by {@see applySearchFilter()}.  For the common
	 * `SEARCH_WILDCARD` / `'*'` call from {@see getRoleCount()}, this is
	 * equivalent to `count($this->_parameterRoles)`.
	 */
	protected function countRolesMatching(string $pattern, string $mode, int $options): int
	{
		$roles = array_values($this->getAllRoles());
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
		return $this->pageRoles(array_values($this->getAllRoles()), $pattern, $mode, $options, $offset, $limit);
	}

	/**
	 * Returns the configured roles and the parameter roles as one map in natural order.
	 * A role present in both stores appears once.
	 * @return array<string, string> lowercase role name => role name.
	 */
	private function getAllRoles(): array
	{
		$roles = $this->getDirectRoles() + $this->_parameterRoles;
		natcasesort($roles);
		return $roles;
	}

	// ── Lifecycle ─────────────────────────────────────────────────────────────

	/**
	 * Runs the parent initialization (inline config + file loading + marks
	 * initialized), then merges any roles found in the configured application
	 * parameter.
	 *
	 * Parameter loading happens after {@see markInitialized()} because
	 * {@see mergeRolesFromValue()} does not check the initialized state; only
	 * configuration-property setters are guarded.
	 *
	 * @param mixed $config module configuration
	 */
	public function init($config): void
	{
		// Parent handles inline config and optional file.
		parent::init($config);	// parent is initialized


		if (($rolesParameterKey = $this->getRolesParameterKey()) !== null) {
			$params = $this->getApplication()->getParameters();
			if (isset($params[$rolesParameterKey])) {
				$this->mergeRolesFromValue($params[$rolesParameterKey]);
			}
		}

		$this->markInitialized();
	}

	protected function saveRolesToParameters()
	{

	}

	protected function serializeParameterRoles($roles, $serialize)
	{
		if ($serialize) {
			return implode(',', $roles);
		} else {
			return array_values(array_filter(array_map('trim', explode(',', $roles)), fn ($role) => $role !== ''));
		}
	}

	// ── Property accessors ────────────────────────────────────────────────────

	/**
	 * Returns the application-parameter key used to load additional roles,
	 * or `null` when the parameter channel is disabled.
	 *
	 * @return null|string
	 */
	public function getRolesParameterKey(): ?string
	{
		return $this->_rolesParameterKey;
	}

	/**
	 * Sets the application-parameter key from which to load additional roles.
	 *
	 * The parameter value may be a comma-separated string or an array of role
	 * names (see class description for all accepted shapes).  Pass an empty
	 * string to disable the parameter channel.
	 *
	 * Must be set before {@see init()} is called.
	 *
	 * @param string $value the application-parameter key, or '' to disable
	 * @throws TInvalidOperationException if the module is already initialized
	 */
	public function setRolesParameterKey($value): void
	{
		$this->assertUninitialized('RolesParameterKey');
		$value = TPropertyValue::ensureString($value);
		$this->_rolesParameterKey = ($value !== '') ? $value : null;
	}

	// ── Subclass hooks ────────────────────────────────────────────────────────

	/**
	 * Returns the message-catalogue key used when a setter is called after init.
	 *
	 * @return string
	 */
	protected function getIsInitializedExceptionKey(): string
	{
		return 'paramrolemanager_property_unchangeable';
	}
}
