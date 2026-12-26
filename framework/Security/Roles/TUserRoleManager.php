<?php

/**
 * TConfigRoleManager class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Security\IUserManager;
use Prado\Security\TUserManager;
use Prado\TModule;
use Prado\Xml\TXmlElement;

/**
 * TUserRoleManager class
 *
 * TUserRoleManager collects the roles a {@see \Prado\Security\TUserManager} declares.
 * `UserManager` is the module id of the user manager and is required. The roles of
 * the user manager are added when the application raises `onInitComplete`.
 *
 * Roles also reach the manager through the two channels of {@see TConfigRoleManager}:
 *
 * 1. **Inline module configuration**:
 *    ```xml
 *    <module id="roles" class="Prado\Security\Roles\TUserRoleManager" UserManager="CoreUserManager">
 *      <role name="Administrator" />
 *      <role name="Editor" />
 *    </module>
 *    ```
 *    PHP equivalent:
 *    ```php
 *    'roles' => [
 *        'class'      => 'Prado\Security\Roles\TUserRoleManager',
 *        'properties' => ['UserManager' => 'CoreUserManager'],
 *        'roles'      => 'Administrator, Editor, Author',
 *    ]
 *    ```
 *
 * 2. **External file** – {@see TConfigRoleManager::setRolesFile()} accepts a PRADO
 *    namespace path to an XML or PHP file in the same role-list format.
 *
 * For roles stored in an application parameter or a database, use
 * {@see TParameterRoleManager} or {@see TDbRoleManager} respectively.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TUserRoleManager extends TConfigRoleManager
{
	/**
	 * @var null|IUserManager|string the user manager, or its module id until {@see init()} resolves it
	 */
	private $_userManager;

	/**
	 * Initializes the module.
	 *
	 * Delegates all source-specific loading to {@see loadRolesOnInit()}, then
	 * calls `parent::init()` for module-level bootstrapping, and finally seals
	 * configuration by calling {@see markInitialized()}.
	 *
	 * @param null|array|TXmlElement $config module configuration
	 */
	public function init($config): void
	{
		if ($this->_userManager === null) {
			throw new TConfigurationException('userrolemanager_usermanager_required');
		}
		$application = $this->getApplication();
		if ($application) {
			if (is_string($this->_userManager)) {
				if (($users = $application->getModule($this->_userManager)) === null) {
					throw new TConfigurationException('userrolemanager_usermanager_inexistent', $this->_userManager);
				}
				if (!($users instanceof IUserManager)) {
					throw new TConfigurationException('userrolemanager_usermanager_invalid', $this->_userManager);
				}
				$this->_userManager = $users;
			}

			$application->attachEventHandler('onInitComplete', [$this, 'loadUserManagerRoles'], 20);
		}
		parent::init($config);
	}


	/**
	 * Initializes the module.
	 *
	 * Loads the Unique Roles from Application TUserManager.
	 *
	 * @param mixed $sender sender of the Authentication event
	 * @param mixed $param event parameter
	 */
	public function loadUserManagerRoles($sender, $param): void
	{
		$userManagers = [];

		if ($this->_userManager) {
			$userManagers[] = $this->_userManager;
		} else {
			$application = $this->getApplication();
			if (!$application) {
				return;
			}
			$managers = $application->getModulesByType(TUserManager::class);
			foreach ($managers as $id => $module) {
				if (!$module) {
					continue;
				}
				$userManagers[] = $module;
			}
		}

		foreach ($userManagers as $manager) {
			if (!method_exists($manager, 'getUniqueRoles')) {
				continue;
			}
			$roles = $manager->getUniqueRoles();
			if ($roles === null) {
				continue;
			}
			foreach ($roles as $roleKey => $roleName) {
				$this->addRole($roleName);
			}
		}
	}

	/**
	 * @return IUserManager user manager instance
	 */
	public function getUserManager()
	{
		return $this->_userManager;
	}

	/**
	 * @param IUserManager|string $provider the user manager module ID or the user manager object
	 * @throws TInvalidOperationException if the module has been initialized or the user manager object is not IUserManager
	 */
	public function setUserManager($provider)
	{
		$this->assertUninitialized('UserManager');
		if (($provider !== null) && !is_string($provider) && !($provider instanceof IUserManager)) {
			throw new TConfigurationException('userrolemanager_usermanager_invalid', is_object($provider) ? $provider::class : $provider);
		}
		$this->_userManager = $provider;
	}
}
