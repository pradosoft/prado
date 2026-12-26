<?php

/**
 * TDbUserManager class
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security;

use Prado\Data\TDataSourceConfig;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Prado;
use Prado\Util\TDbModule;
use Prado\Util\IDbModule;
use Prado\Util\Traits\TInitializedTrait;

/**
 * TDbUserManager class
 *
 * TDbUserManager manages user accounts that are stored in a database.
 * TDbUserManager is mainly designed to be used together with {@see \Prado\Security\TAuthManager}
 * which manages how users are authenticated and authorized in a Prado application.
 *
 * To use TDbUserManager together with TAuthManager, configure them in
 * the application configuration like following:
 * ```xml
 * <modules>
 *     <module id="db"
 *         class="Prado\Data\TDataSourceConfig" ..../>
 *     <module id="users"
 *         class="Prado\Security\TDbUserManager"
 *         UserClass="Path\To\MyUserClass"
 *         ConnectionID="db" />
 *     <module id="auth"
 *         class="Prado\Security\TAuthManager"
 *         UserManager="users" LoginPage="Path\To\LoginPage" />
 * </modules>
 * ```
 *
 * PHP configuration style:
 * ```php
 * return [
 *     'modules' => [
 *         'db' => ['class' => 'Prado\Data\TDataSourceConfig', ...],
 *         'users' => [
 *             'class' => 'Prado\Security\TDbUserManager',
 *             'properties' => ['UserClass' => 'Path\To\MyUserClass', 'ConnectionID' => 'db'],
 *         ],
 *         'auth' => [
 *             'class' => 'Prado\Security\TAuthManager',
 *             'properties' => ['UserManager' => 'users', 'LoginPage' => 'Path\To\LoginPage'],
 *         ],
 *     ],
 * ];
 * ```
 *
 * In the above, {@see setUserClass UserClass} specifies what class will be used
 * to create user instance. The class must extend from {@see \Prado\Security\TDbUser}.
 * {@see setConnectionID ConnectionID} refers to the ID of a {@see \Prado\Data\TDataSourceConfig} module
 * which specifies how to establish database connection to retrieve user information.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.1.0
 */
class TDbUserManager extends TDbModule implements IUserManager, IDbModule
{
	use TInitializedTrait;

	private $_guestName = 'Guest';
	private $_userClass = '';
	private $_userFactory;

	/**
	 * Initializes.
	 * @param null|array|\Prado\Xml\TXmlElement $config module configuration
	 */
	public function init($config)
	{
		if ($this->_userClass === '') {
			throw new TConfigurationException('dbusermanager_userclass_required');
		}
		$this->_userFactory = Prado::createComponent($this->_userClass, $this);
		if (!($this->_userFactory instanceof TDbUser)) {
			throw new TInvalidDataTypeException('dbusermanager_userclass_invalid', $this->_userClass);
		}
		parent::init($config);
		$this->markInitialized();
	}

	/**
	 * @return string the user class name in namespace format. Defaults to empty string, meaning not set.
	 */
	public function getUserClass()
	{
		return $this->_userClass;
	}

	/**
	 * @param string $value the user class name in namespace format. The user class must extend from {@see \Prado\Security\TDbUser}.
	 * @throws \Prado\Exceptions\TInvalidOperationException when set after the module is initialized.
	 */
	public function setUserClass($value)
	{
		$this->assertUninitialized('UserClass');
		$this->_userClass = $value;
	}

	/**
	 * @return string guest name, defaults to 'Guest'
	 */
	public function getGuestName()
	{
		return $this->_guestName;
	}

	/**
	 * @param string $value name to be used for guest users.
	 */
	public function setGuestName($value)
	{
		$this->_guestName = $value;
	}

	/**
	 * Validates if the username and password are correct.
	 * @param string $username user name
	 * @param string $password password
	 * @return bool true if validation is successful, false otherwise.
	 */
	public function validateUser($username, #[\SensitiveParameter] $password)
	{
		return $this->_userFactory->validateUser($username, $password);
	}

	/**
	 * Returns a user instance given the user name.
	 * @param null|string $username user name, null if it is a guest.
	 * @return TUser the user instance, null if the specified username is not in the user database.
	 */
	public function getUser($username = null)
	{
		if ($username === null) {
			$user = Prado::createComponent($this->_userClass, $this);
			$user->setIsGuest(true);
			return $this->onFinalizeUser($user);
		} else {
			$user = $this->_userFactory->createUser($username);
			return $user === null ? null : $this->onFinalizeUser($user);
		}
	}

	/**
	 * Raises the `onFinalizeUser` event so attached handlers can adjust a user
	 * object after creation, before {@see getUser()} returns it.
	 * @param TDbUser $user the user to finalize
	 * @return TDbUser the finalized user
	 * @since 4.4.0
	 */
	public function onFinalizeUser($user)
	{
		$this->raiseEvent('onFinalizeUser', $this, $user);
		return $user;
	}

	/**
	 * @return string if the using class wants a sqlite db then return the name.
	 * @since 4.3.3
	 */
	protected function getConnectionInvalidExceptionKey(): string
	{
		return 'dbusermanager_connectionid_invalid';
	}

	/**
	 * @return string the error message key when createDbConnection has no ConnectionID and no sqlite database.
	 * @since 4.3.3
	 */
	protected function getConnectionRequiredExceptionKey(): string
	{
		return 'dbusermanager_connectionid_required';
	}

	/**
	 * Returns a user instance according to auth data stored in a cookie.
	 * @param \Prado\Web\THttpCookie $cookie the cookie storing user authentication information
	 * @return TDbUser the user instance generated based on the cookie auth data, null if the cookie does not have valid auth data.
	 * @since 3.1.1
	 */
	public function getUserFromCookie($cookie)
	{
		return $this->_userFactory->createUserFromCookie($cookie);
	}

	/**
	 * Saves user auth data into a cookie.
	 * @param \Prado\Web\THttpCookie $cookie the cookie to receive the user auth data.
	 * @since 3.1.1
	 */
	public function saveUserToCookie($cookie)
	{
		$user = $this->getApplication()->getUser();
		if ($user instanceof TDbUser) {
			$user->saveUserToCookie($cookie);
		}
	}
}
