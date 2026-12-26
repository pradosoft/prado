<?php

/**
 * TDbUserManager class
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security;

use Prado\Data\TDbPropertiesTrait;
use Prado\Data\TDataSourceConfig;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Security\Traits\TUserManagerTrait;
use Prado\TApplication;
use Prado\Util\IDbModule;
use Prado\Util\TDbModule;
use Prado\Util\Traits\TInitializedTrait;
use Prado\Xml\TXmlElement;

/**
 * TDbUserManager class
 *
 * TDbUserManager manages user accounts stored in a database.
 * It is designed to be used together with {@see \Prado\Security\TAuthManager},
 * which handles authentication and authorization in a Prado application.
 *
 * To use TDbUserManager together with TAuthManager, configure them in
 * the application configuration like the following:
 * ```xml
 * <module id="db"
 *     class="Prado\Data\TDataSourceConfig" ..../>
 * <module id="users"
 *     class="Prado\Security\TDbUserManager"
 *     UserClass="Path\To\MyUserClass"
 *     ConnectionID="db">
 *   <user email="noreply@example.com" locale="en-US" />
 * </module>
 * <module id="auth"
 *     class="Prado\Security\TAuthManager"
 *     UserManager="users" LoginPage="Path\To\LoginPage" />
 * ```
 *
 * PHP configuration style:
 * ```php
 * array(
 *   'users' => array(
 *     'class'      => 'Prado\Security\TDbUserManager',
 *     'properties' => array('UserClass' => 'Path\To\MyUserClass', 'ConnectionID' => 'db'),
 *     'users'      => array(
 *       array('email' => 'noreply@example.com', 'locale' => 'en-US'),
 *     ),
 *   ),
 * )
 * ```
 *
 * {@see setUserClass UserClass} specifies the class used to create user instances.
 * The class must extend {@see \Prado\Security\TDbUser} and implement the abstract
 * {@see TDbUser::validateUser()} and {@see TDbUser::createUser()} methods.
 * {@see setConnectionID ConnectionID} refers to the module ID of a
 * {@see \Prado\Data\TDataSourceConfig} that provides the database connection.
 *
 * One or more `<user>` elements may appear inside the module configuration. Their attributes
 * define default property values applied to every user object created by {@see getUser()} and
 * {@see getUserFromCookie()}. Each attribute key maps to a setter on the UserClass
 * (e.g. `email` → `setEmail()`); an unrecognised key throws a
 * {@see \Prado\Exceptions\TConfigurationException} at load time. The `name`, `password`, and
 * `roles` keys are reserved and silently stripped — those are managed by the database.
 * When multiple `<user>` elements are present, their attributes are merged with later values
 * taking precedence.
 *
 * Role management is handled by the {@see \Prado\Security\Roles\IRoleManager} subsystem
 * rather than by this module directly.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 3.1.0
 */
class TDbUserManager extends TDbModule implements IUserManager, IDbModule
{
	use TInitializedTrait;
	use TUserManagerTrait;

	/**
	 * The default user class. It is empty because {@see TDbUser} is abstract; a
	 * subclass redeclares the constant to supply a concrete default.
	 * @since 4.4.0
	 */
	public const DEFAULT_USER_CLASS = '';

	/** @var string The namespaced class of the User Factory. */
	private $_userClass = '';

	/** @var null|TDbUser The user factory instance. Created during {@see init()}. */
	private $_userFactory;

	/**
	 * @var array Default property values applied to every user created by the factory.
	 * @since 4.4.0
	 */
	private $_userDefaults = [];

	/**
	 * Initializes default UserClass from the class constants.
	 * @since 4.4.0
	 */
	public function __construct()
	{
		$this->setUserClassDirect(static::DEFAULT_USER_CLASS);
		parent::__construct();
	}

	/**
	 * Initializes the module.
	 * Validates and instantiates the configured {@see setUserClass UserClass}, then
	 * stores the instance as the user factory used by {@see getUser()} and
	 * {@see validateUser()}. Also initializes the parent {@see \Prado\Util\TDbModule}
	 * which sets up the database connection.
	 * @param array|\Prado\Xml\TXmlElement $config module configuration
	 * @throws \Prado\Exceptions\TConfigurationException if UserClass is not set
	 * @throws \Prado\Exceptions\TInvalidDataTypeException if UserClass does not extend {@see TDbUser}
	 */
	public function init($config)
	{
		$userClass = $this->getUserClass();
		if ($userClass === '') {
			throw new TConfigurationException('dbusermanager_userclass_required');
		}
		$userFactory = Prado::createComponent($userClass, $this);
		if (!($userFactory instanceof TDbUser)) {
			throw new TInvalidDataTypeException('dbusermanager_userclass_invalid', $userClass);
		}
		$this->setUserFactory($userFactory);
		$this->loadUserDefaults($config);
		parent::init($config);
		$this->markInitialized();
	}

	/**
	 * Returns the user factory instance, or null if the module has not been initialized.
	 * @return null|TDbUser the user factory instance
	 * @since 4.4.0
	 */
	protected function getUserFactory(): ?TDbUser
	{
		return $this->_userFactory;
	}

	/**
	 * Stores the user factory instance created during {@see init()}.
	 * @param null|TDbUser $value the user factory instance
	 * @since 4.4.0
	 */
	private function setUserFactory(?TDbUser $value): void
	{
		$this->_userFactory = $value;
	}

	/**
	 * Returns the user class name used to instantiate the user factory and user objects.
	 * Defaults to an empty string (not set); must be configured before {@see init()} runs.
	 * @return string the user class name in namespace format
	 * @since 3.1.0
	 */
	public function getUserClass()
	{
		return $this->_userClass;
	}

	/**
	 * Sets the class used to instantiate user objects and act as the user factory.
	 * The class must extend {@see \Prado\Security\TDbUser}. Must be set before the module
	 * is initialized.
	 * @param string $value the user class name in namespace format
	 * @throws \Prado\Exceptions\TInvalidOperationException if the module is already initialized
	 * @since 3.1.0
	 */
	public function setUserClass($value)
	{
		$this->assertUninitialized('UserClass');
		$this->setUserClassDirect($value);
	}

	/**
	 * Stores the user class name without the initialization guard of {@see setUserClass()}.
	 * @param string $value the user class name in namespace format
	 * @since 4.4.0
	 */
	protected function setUserClassDirect($value)
	{
		$this->_userClass = $value;
	}

	/**
	 * Converts XML `<user>` child elements to a PHP config array.
	 * @param ?TXmlElement $xmlNode the XML element to convert
	 * @return array PHP array with optional 'users' key
	 * @since 4.4.0
	 */
	protected function configXml2Php(?TXmlElement $xmlNode): array
	{
		$phpConfig = [];
		if ($xmlNode) {
			$users = $xmlNode->getElementsAttrArrayByTagName('user');
			if (!empty($users)) {
				$phpConfig['users'] = $users;
			}
		}
		return $phpConfig;
	}

	/**
	 * Loads user default properties from the module config.
	 * @param array|\Prado\Xml\TXmlElement $config module configuration
	 * @since 4.4.0
	 */
	protected function loadUserDefaults($config): void
	{
		if ($config instanceof TXmlElement) {
			$config = $this->configXml2Php($config);
		}
		if (is_array($config)) {
			$this->loadUserDefaultsFromPhp($config);
		}
	}

	/**
	 * Merges user default entries from a PHP config array into the in-memory defaults store.
	 * The `name`, `password`, and `roles` keys are reserved and silently stripped.
	 * @param array $config array with optional 'users' key
	 * @throws \Prado\Exceptions\TConfigurationException if a key has no matching setter on UserClass
	 * @since 4.4.0
	 */
	private function loadUserDefaultsFromPhp(array $config): void
	{
		if (!isset($config['users']) || !is_array($config['users'])) {
			return;
		}
		$userClass = $this->getUserClass();
		foreach ($config['users'] as $entry) {
			$reserved = array_flip($this->getReservedUserKeys());
			$props = array_filter((array) $entry, fn ($key) => !isset($reserved[strtolower((string) $key)]), ARRAY_FILTER_USE_KEY);
			foreach ($props as $key => $value) {
				if (!method_exists($userClass, 'set' . ucfirst($key))) {
					throw new TConfigurationException('dbusermanager_user_property_invalid', $key, $userClass);
				}
			}
			$this->_userDefaults = array_merge($this->_userDefaults, $props);
		}
	}

	/**
	 * @return bool whether any user default properties are defined
	 * @since 4.4.0
	 */
	public function hasUserDefaults(): bool
	{
		return !empty($this->_userDefaults);
	}

	/**
	 * @return array the default property values applied to every user created by the factory
	 * @since 4.4.0
	 */
	public function getUserDefaults(): array
	{
		return $this->_userDefaults;
	}

	/**
	 * Applies the configured user defaults to $user by calling each stored setter.
	 * @param TDbUser $user
	 * @since 4.4.0
	 */
	protected function applyUserDefaults(TDbUser $user): void
	{
		foreach ($this->_userDefaults as $key => $value) {
			$user->{'set' . ucfirst($key)}($value);
		}
	}

	/**
	 * Validates a username and password by delegating to the user factory's
	 * {@see TDbUser::validateUser()} implementation.
	 * @param string $username user name
	 * @param string $password plain-text password
	 * @return bool true if the credentials are valid, false otherwise
	 */
	public function validateUser($username, #[\SensitiveParameter] $password)
	{
		$userFactory = $this->assertUserFactory();
		return $userFactory->validateUser($username, $password);
	}

	/**
	 * Returns a user instance for the given username, or a guest user when null is passed.
	 * For non-guest users the user factory's {@see TDbUser::createUser()} is called.
	 * {@see onFinalizeUser()} is raised on the resulting object before it is returned so
	 * that attached behaviors can augment it.
	 * @param null|string $username user name, or null for a guest user
	 * @return null|TDbUser the user instance, or null if the username is not in the database
	 */
	public function getUser($username = null)
	{
		if ($username === null) {
			$user = Prado::createComponent($this->getUserClass(), $this);
			$user->setIsGuest(true);
		} else {
			$userFactory = $this->assertUserFactory();
			$user = $userFactory->createUser($username);
		}
		if ($user) {
			$this->applyUserDefaults($user);
			$this->onFinalizeUser($user);
		}
		return $user;
	}

	/**
	 * Returns a user instance by delegating to the user factory's
	 * {@see TDbUser::createUserFromCookie()} implementation.
	 * {@see onFinalizeUser()} is raised on the result before it is returned.
	 * @param \Prado\Web\THttpCookie $cookie the cookie storing user authentication information
	 * @return null|TDbUser the user instance, or null if the cookie contains invalid auth data
	 * @since 3.1.1
	 */
	public function getUserFromCookie($cookie)
	{
		$userFactory = $this->assertUserFactory();
		$user = $userFactory->createUserFromCookie($cookie);
		if ($user) {
			$this->applyUserDefaults($user);
			$this->onFinalizeUser($user);
		}
		return $user;
	}

	/**
	 * Saves user auth data into a cookie by delegating to the current application user's
	 * {@see TDbUser::saveUserToCookie()} implementation (if the user is a {@see TDbUser}).
	 * Does nothing when the current user is not an instance of {@see TDbUser}.
	 * @param \Prado\Web\THttpCookie $cookie the cookie to receive the user auth data
	 * @since 3.1.1
	 */
	public function saveUserToCookie($cookie)
	{
		if (!($app = $this->getApplication())) {
			return;
		}
		$user = $app->getUser();
		if ($user instanceof TDbUser) {
			$user->saveUserToCookie($cookie);
		}
	}

	/**
	 * Returns the error message key used when the configured ConnectionID does not refer
	 * to a valid {@see \Prado\Data\TDataSourceConfig} module.
	 * @return string error message catalogue key
	 * @since 4.3.3
	 */
	protected function getConnectionInvalidExceptionKey(): string
	{
		return 'dbusermanager_connectionid_invalid';
	}

	/**
	 * Returns the error message key used when no ConnectionID has been configured and no
	 * SQLite fallback is available.
	 * @return string error message catalogue key
	 * @since 4.3.3
	 */
	protected function getConnectionRequiredExceptionKey(): string
	{
		return 'dbusermanager_connectionid_required';
	}

	/**
	 * Returns the user factory, throwing if the module has not been initialized.
	 * Used internally by {@see validateUser()}, {@see getUser()}, and
	 * {@see getUserFromCookie()} to guard against calls before {@see init()} completes.
	 * @throws \Prado\Exceptions\TInvalidOperationException if the module has not been initialized
	 * @return TDbUser the user factory instance
	 * @since 4.4.0
	 */
	protected function assertUserFactory(): TDbUser
	{
		$userFactory = $this->getUserFactory();
		if (!$userFactory) {
			throw new TInvalidOperationException('dbusermanager_userfactory_required');
		}
		return $userFactory;
	}
}
