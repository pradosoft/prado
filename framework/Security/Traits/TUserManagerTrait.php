<?php

/**
 * TUserManagerTrait class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Traits;

use Prado\Security\IUser;

/**
 * TUserManagerTrait trait.
 *
 * TUserManagerTrait provides the shared implementation that both {@see \Prado\Security\TUserManager}
 * and {@see \Prado\Security\TDbUserManager} need beyond the bare {@see \Prado\Security\IUserManager}
 * interface. It is the designated home for any future additions to IUserManager until those
 * additions are stable enough to be promoted into the interface itself.
 *
 * Functionality provided:
 * - **`GuestName`** property — the display name given to unauthenticated users (default `'Guest'`),
 *   returned by {@see getGuestName()} and configured by {@see setGuestName()}.
 * - **`getUserClass()` fallback** — returns {@see \Prado\Security\IUser}`::`class as a safe
 *   default for the user class. Classes using this trait (TUserManager, TDbUserManager) override
 *   this with their own implementation backed by a real `_userClass` property.
 * - **`onFinalizeUser()` event** — raised on the user manager just before a freshly created user
 *   object is returned from `getUser()` or the cookie methods. Attached behaviors and handlers
 *   receive `($sender, $user)` and may augment the user (e.g., assign extra roles, decorate the
 *   object) without subclassing the manager.
 *
 * Classes that use this trait must also implement (or inherit) `raiseEvent()`, as
 * `onFinalizeUser` delegates directly to it.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TUserManagerTrait
{
	/** @var string The name of users who are not logged in. */
	private $_guestName = 'Guest';

	/**
	 * Returns the user class name in namespace format.
	 * This fallback returns {@see \Prado\Security\IUser}`::`class. Classes that use this
	 * trait (e.g. {@see \Prado\Security\TUserManager}, {@see \Prado\Security\TDbUserManager})
	 * override this method with an implementation backed by their own `_userClass` property.
	 * @return string fully-qualified class name
	 */
	public function getUserClass()
	{
		return IUser::class;
	}

	/**
	 * Returns the name used for unauthenticated (guest) users.
	 * @return string guest display name; defaults to `'Guest'`
	 */
	public function getGuestName()
	{
		return $this->_guestName;
	}

	/**
	 * Sets the name used for unauthenticated (guest) users.
	 * @param string $value the name to use for guest users
	 */
	public function setGuestName($value)
	{
		$this->_guestName = $value;
	}

	/**
	 * Returns the user config keys that are stripped before storing extra user properties.
	 * Override to add keys reserved by a subclass.
	 * @return array<string> list of reserved keys (default: `['name', 'password', 'roles']`)
	 */
	protected function getReservedUserKeys(): array
	{
		return ['name', 'password', 'roles'];
	}

	/**
	 * Raises the `onFinalizeUser` event just before a newly created user object is
	 * returned from {@see getUser()} or the cookie methods.
	 * Handlers receive `($sender, $user)` and may augment the user (e.g., attach extra
	 * roles or decorate the object) without subclassing the manager.
	 * @param IUser $user the user object about to be returned
	 * @return IUser the finalized user
	 */
	public function onFinalizeUser($user)
	{
		$this->raiseEvent('onFinalizeUser', $this, $user);
		return $user;
	}
}
