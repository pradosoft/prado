<?php

/**
 * TUserManager class
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Security\Behaviors\IDigestAuthUserManager;
use Prado\TApplication;
use Prado\TComponentReflection;
use Prado\TPropertyValue;
use Prado\Util\Traits\TModuleConfigurationFileTrait;
use Prado\Util\Traits\TInitializedTrait;
use Prado\Xml\TXmlElement;

/**
 * TUserManager class
 *
 * TUserManager manages a static list of users {@see \Prado\Security\TUser}.
 * XML configuration style:
 * ```xml
 * <module id="users" class="Prado\Security\TUserManager"
 *         UserClass="MyApp\Security\MyUser"
 *         PasswordMode="Bcrypt">
 *   <user name="Joe" password="$2y$..." email="joe@example.com" />
 *   <user name="John" password="$2y$..." AccountId="0012345" />
 *   <user name="Jerry" password="$2y$..." roles="Writer,Administrator" />
 *   <role name="Administrator" users="John" />
 *   <role name="Writer" users="Joe,John" />
 * </module>
 * ```
 *
 * PHP configuration style:
 * ```php
 * array(
 *   'users' => array(
 *      'class' => 'Prado\Security\TUserManager',
 *      'properties' => array(
 *         'UserClass'    => 'MyApp\Security\MyUser',
 *         'PasswordMode' => 'Bcrypt',
 *       ),
 *       'users' => array(
 *          array('name'=>'Joe','password'=>'$2y$...','email'=>'joe@example.com'),
 *          array('name'=>'John','password'=>'$2y$...','accountid'=>'0012345' ),
 *          array('name'=>'Jerry','password'=>'$2y$...','roles'=>'Administrator,Writer'),
 *       ),
 *       'roles' => array(
 *          array('name'=>'Administrator','users'=>'John'),
 *          array('name'=>'Writer','users'=>'Joe,John'),
 *       ),
 *    ),
 * )
 * ```
 *
 * Any XML attribute (or PHP array key) on a `user` entry beyond `name`,
 * `password`, and `roles` is treated as an extra property and will be set on
 * the {@see TUser} instance returned by {@see getUser()}.  A custom
 * {@see setUserClass UserClass} may be configured to use a subclass that
 * exposes those setters; TUserManager validates each extra attribute against
 * the user class at load time and throws {@see \Prado\Exceptions\TConfigurationException}
 * if the setter does not exist.
 *
 * A special `isguest="true"` attribute on a `<user>` element (or `'isguest' => true`
 * in the PHP array) marks that entry as the **guest-user template**.  Its `name`
 * (if non-empty) overrides the module's {@see setGuestName GuestName}; its `roles`
 * are assigned to every guest instance; and any extra attributes are applied as
 * properties.  The entry is not added to the regular user list.  Example:
 * ```xml
 * <user isguest="true" roles="Reader" Email="None" DefaultValue="21" />
 * ```
 *
 * XML configuration is normalized to the PHP array format internally, so
 * only one parsing path exists.
 *
 * User information can also be loaded from an external file specified by
 * {@see setUserFile UserFile} property. The property only accepts a file path
 * in namespace format; the file format is identical to the configuration
 * above.
 *
 * The user passwords may be specified as clear text or hashed by setting
 * {@see setPasswordMode PasswordMode} to one of the modes defined in
 * {@see \Prado\Security\TUserManagerPasswordMode}: <b>Clear</b>, <b>MD5</b>, <b>SHA1</b>,
 * <b>sha256</b>, <b>sha384</b>, <b>sha512</b>, <b>Bcrypt</b>, <b>Argon2i</b>, or <b>Argon2id</b>.
 * The default name for a guest user is <b>Guest</b>. It may be changed
 * by setting {@see setGuestName GuestName} property.
 *
 * The auto-login cookie holds the user name and an HMAC token keyed by the security manager's
 * {@see \Prado\Security\TSecurityManager::getCookieValidationKey() CookieValidationKey}.
 *
 * TUserManager may be used together with {@see \Prado\Security\TAuthManager} which manages
 * how users are authenticated and authorized in a Prado application.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Carl Mathisen <carl@kamikazemedia.no>
 * @author Brad Anderson <belisoful@icloud.com> UAP-SE, User Class and properties, extended password modes
 * @since 3.0
 */
class TUserManager extends \Prado\TModule implements IUserManager, IDigestAuthUserManager
{
	use TInitializedTrait;
	use TModuleConfigurationFileTrait;

	/** Default guest name. @since 4.4.0 */
	public const DEFAULT_GUEST_NAME = 'Guest';
	/** Default user class. @since 4.4.0 */
	public const DEFAULT_USER_CLASS = TUser::class;
	/** Default password mode. @since 4.4.0 */
	public const DEFAULT_PASSWORD_MODE = TUserManagerPasswordMode::SHA1;

	/**
	 * @var array list of users managed by this module
	 */
	private $_users = [];
	/**
	 * @var array<string,list<string>> per-user role lists indexed by lowercase
	 *   username; each value is a flat 0-indexed list of lowercase role names.
	 *   Public {@see getRoles()} converts back to canonical casings via
	 *   {@see $_roleCanonical}.  Stored lowercase so role lookups and dedup
	 *   stay case-insensitive without a per-comparison `strtolower()` call.
	 */
	private $_roles = [];
	/**
	 * @var array<string,array<string,string>> extra per-user properties indexed by lowercase username
	 * @since 4.4.0
	 */
	private $_userProperties = [];
	/**
	 * @var string guest name
	 */
	private $_guestName;
	/**
	 * @var list<string> guest-default role names stored lowercase (see
	 *   {@see $_roles}); {@see getUser()} canonicalizes them before assignment
	 *   to the returned guest instance.
	 * @since 4.4.0
	 */
	private array $_guestRoles = [];
	/**
	 * @var array<string,string> extra properties applied to every guest user, loaded from the `isguest` configuration entry.
	 * @since 4.4.0
	 */
	private array $_guestProperties = [];
	/**
	 * @var string fully-qualified user class name
	 * @since 4.4.0
	 */
	private $_userClass;
	/**
	 * @var TUserManagerPasswordMode password mode
	 */
	private $_passwordMode;
	/**
	 * @var string user/role information file
	 */
	private $_userFile;
	/**
	 * @var array<string,string> lowercase role name → first-seen canonical
	 *   casing.  Drives canonicalization in {@see getRoles()} / {@see getUser()}
	 *   and, via its values in insertion order, the distinct-role result of
	 *   {@see getUniqueRoles()}.
	 * @since 4.4.0
	 */
	private array $_roleCanonical = [];

	/**
	 * Constructor.
	 *
	 * Initialises defaults from the class constants so that subclasses can
	 * override them by redeclaring the relevant `DEFAULT_*` constant.
	 */
	public function __construct()
	{
		$this->setGuestName(static::DEFAULT_GUEST_NAME);
		$this->setUserClassDirect(static::DEFAULT_USER_CLASS);
		$this->setPasswordMode(static::DEFAULT_PASSWORD_MODE);
		parent::__construct();
	}

	/**
	 * Initializes the module.
	 * This method is required by IModule and is invoked by application.
	 * It loads user/role information from the module configuration.
	 * @param null|array|\Prado\Xml\TXmlElement $config module configuration
	 */
	public function init($config)
	{
		$userClassName = $this->getUserClass();
		$class = Prado::usingClass($userClassName);
		if ($class === null || $class === false || !is_a($class, TUser::class, true)) {
			throw new TInvalidDataTypeException('usermanager_userclass_invalid', $userClassName);
		}
		$this->setUserClassDirect($class);

		$this->loadUserData($config);
		if (($file = $this->getUserFile()) !== null) {
			$type = $this->getApplication()?->getConfigurationType();
			$this->loadUserData($this->readConfigurationFile($type, $file));
		}
		parent::init($config);
		$this->markInitialized();
	}

	/**
	 * Loads user/role information from the module configuration.
	 *
	 * XML configuration is normalized to the PHP array format via
	 * {@see xmlConfigToPhp()} so that only one parsing path exists.
	 * @param null|array|TXmlElement $config the variable containing the user information.
	 * @return bool true when the configuration is empty or loaded, false when
	 *   it is neither an XML node nor an array.
	 */
	private function loadUserData($config)
	{
		if (empty($config)) {
			return true;
		}
		if ($config instanceof TXmlElement) {
			$config = $this->xmlConfigToPhp($config);
		}
		if (!is_array($config)) {
			return false;
		}
		$this->loadUserDataFromPhp($config);
		return true;
	}

	/**
	 * Converts an XML configuration node to the PHP array format consumed by
	 * {@see loadUserDataFromPhp()}.
	 *
	 * Delegates to {@see TXmlElement::getElementsAttrArrayByTagName()} for each
	 * tag, which returns every matching child element's attributes as an
	 * associative array, preserving attribute names verbatim.
	 * @param TXmlElement $xmlNode the XML node containing user/role elements.
	 * @return array the PHP array representation of the configuration.
	 * @since 4.4.0
	 */
	private function xmlConfigToPhp(TXmlElement $xmlNode): array
	{
		return [
			'users' => $xmlNode->getElementsAttrArrayByTagName('user'),
			'roles' => $xmlNode->getElementsAttrArrayByTagName('role'),
		];
	}

	/**
	 * Loads user/role information from a PHP array.
	 *
	 * The reserved keys `name`, `password`, `roles`, and `isguest` are handled as
	 * core directives.  All remaining keys in a user entry are treated as extra
	 * properties and stored in {@see getUserProperties()} after being validated
	 * against the configured {@see getUserClass() user class}.
	 *
	 * A user entry that carries a truthy `isguest` key (case-insensitive) is
	 * treated as the guest-user configuration template: its `name` (if non-empty)
	 * overrides the module {@see getGuestName GuestName}, its `roles` are stored as
	 * guest default roles, and any extra properties are stored as guest extra
	 * properties.  The entry is not added to the regular user list.
	 * @param array $config the array containing the user information.
	 */
	private function loadUserDataFromPhp($config)
	{
		// Direct accessors return the raw lowercase storage form; getRoles()
		// would canonicalize and mix casings across multi-pass init.
		$users = $this->getUsers();
		$roles = $this->getRolesDirect();
		$userProperties = $this->getUserProperties();
		$canonical = $this->getRoleCanonicalDirect();

		// Trim and drop blanks without lowercasing, so the canonical map keeps
		// the first-seen casing; strtolower() handles dedup keys per entry.
		$nameFlags = TPropertyValue::FILTER_TRIM_VALUE | TPropertyValue::FILTER_BLANK;

		// Pass 1 — register canonical role casings from <role> tags, so
		// `<role name="Admin">` wins over a later inline `roles="admin"`.
		if (isset($config['roles']) && is_array($config['roles'])) {
			foreach ($config['roles'] as $role) {
				if (!is_array($role)) {
					continue;
				}
				$lRole = array_change_key_case($role, CASE_LOWER);
				$name = TPropertyValue::ensureNullIf($lRole['name'] ?? null, $nameFlags);
				if ($name === null) {
					continue;
				}
				$canonical[strtolower($name)] ??= $name;
			}
		}

		// Pass 2 — load users: passwords, inline roles, extras, and guest
		// entries.
		if (isset($config['users']) && is_array($config['users'])) {
			foreach ($config['users'] as $user) {
				if (!is_array($user)) {
					continue;
				}
				// Lowercase keys for built-in attribute lookup; the original
				// $user keeps its casing for extra-property keys.
				$lUser = array_change_key_case($user, CASE_LOWER);

				// --- Guest configuration entry ---
				if (TPropertyValue::ensureBoolean($lUser['isguest'] ?? false)) {
					$guestName = TPropertyValue::ensureNullIf($lUser['name'] ?? null, $nameFlags);
					if ($guestName !== null) {
						$this->setGuestName($guestName);
					}
					// `roles` accepts a CSV string or PHP array; ensureArrayOfType
					// normalizes both to a flat list of trimmed names.
					$guestRoles = $this->getGuestRolesDirect();
					foreach (TPropertyValue::ensureArrayOfType($lUser['roles'] ?? '', TPropertyValue::TYPE_STRING, $nameFlags) as $role) {
						$lower = strtolower($role);
						$canonical[$lower] ??= $role;
						if (!in_array($lower, $guestRoles, true)) {
							$guestRoles[] = $lower;
						}
					}
					$this->setGuestRolesDirect($guestRoles);
					$extra = $this->_filterUserExtra($user);
					if (!empty($extra)) {
						$this->validateUserProperties($extra);
						$this->setGuestPropertiesDirect(array_merge($this->getGuestPropertiesDirect(), $extra));
					}
					continue;
				}

				// --- Regular user entry ---
				$name = TPropertyValue::ensureNullIf($lUser['name'] ?? null, $nameFlags);
				if ($name === null) {
					continue;
				}
				$lname = strtolower($name);
				$users[$lname] = TPropertyValue::ensureString($lUser['password'] ?? '');
				foreach (TPropertyValue::ensureArrayOfType($lUser['roles'] ?? '', TPropertyValue::TYPE_STRING, $nameFlags) as $role) {
					$lower = strtolower($role);
					$canonical[$lower] ??= $role;
					if (!in_array($lower, $roles[$lname] ?? [], true)) {
						$roles[$lname][] = $lower;
					}
				}
				$extra = $this->_filterUserExtra($user);
				if (!empty($extra)) {
					$this->validateUserProperties($extra);
					$userProperties[$lname] = array_merge($userProperties[$lname] ?? [], $extra);
				}
			}
		}

		// Pass 3 — assign <role> tag users to their roles; canonical casing
		// is already set from pass 1.
		if (isset($config['roles']) && is_array($config['roles'])) {
			foreach ($config['roles'] as $role) {
				if (!is_array($role)) {
					continue;
				}
				$lRole = array_change_key_case($role, CASE_LOWER);
				$name = TPropertyValue::ensureNullIf($lRole['name'] ?? null, $nameFlags);
				if ($name === null) {
					continue;
				}
				$lowerRole = strtolower($name);
				foreach (TPropertyValue::ensureArrayOfType($lRole['users'] ?? '', TPropertyValue::TYPE_STRING, $nameFlags) as $user) {
					$ulname = strtolower($user);
					if (!in_array($lowerRole, $roles[$ulname] ?? [], true)) {
						$roles[$ulname][] = $lowerRole;
					}
				}
			}
		}

		$this->setUsersDirect($users);
		$this->setRolesDirect($roles);
		$this->setUserPropertiesDirect($userProperties);
		$this->setRoleCanonicalDirect($canonical);
	}

	/**
	 * Returns the extra attributes from a raw user entry array, excluding the
	 * built-in keys `name`, `password`, `roles`, and `isguest` in any casing.
	 *
	 * Original key casing is preserved so that {@see TComponent::setSubProperty()}
	 * can resolve the correct setter (e.g. `AccountId` → `setAccountId()`).
	 * @param array<string,string> $user the raw user entry.
	 * @return array<string,string> the extra attributes.
	 * @since 4.4.0
	 */
	private function _filterUserExtra(array $user): array
	{
		$skip = ['name' => true, 'password' => true, 'roles' => true, 'isguest' => true];
		$extra = [];
		foreach ($user as $key => $val) {
			if (!isset($skip[strtolower($key)])) {
				$extra[$key] = $val;
			}
		}
		return $extra;
	}

	/**
	 * Validates that each key in the extra-property map corresponds to a
	 * settable property on the configured user class.
	 *
	 * If the user class has not been loaded yet (lazy autoloading), validation
	 * is skipped silently; any missing setters will surface as exceptions at
	 * {@see getUser()} call time.
	 * @param array<string,string> $properties the extra attribute map to validate.
	 * @throws TConfigurationException if a property has no matching setter on the user class.
	 * @since 4.4.0
	 */
	private function validateUserProperties(array $properties): void
	{
		$userClass = $this->getUserClass();
		$ref = TComponentReflection::getReflectionClassByType($userClass);
		if ($ref === null) {
			return;
		}
		foreach (array_keys($properties) as $name) {
			if (!$ref->hasMethod('set' . ucfirst($name))) {
				throw new TConfigurationException(
					'usermanager_userclass_property_invalid',
					$name,
					$userClass
				);
			}
		}
	}

	/**
	 * Returns the map of all users.
	 *
	 * Each key is a username in lower case; each value is the corresponding
	 * stored password (clear text or hash, per {@see getPasswordMode()}).
	 * @return array<string,string> map of lowercase username to stored password.
	 */
	public function getUsers()
	{
		return $this->_users;
	}

	/**
	 * Replaces the user list with the given map.
	 * @param array $value map of lowercase username to password.
	 * @since 4.4.0
	 */
	protected function setUsersDirect(array $value): void
	{
		$this->_users = $value;
	}

	/**
	 * Computes the RFC 7616 HA1 token for `$username`.
	 *
	 * Only {@see TUserManagerPasswordMode::Clear} mode is supported; all other
	 * modes return `null` because HA1 requires the recoverable plain-text
	 * password (`H(username ":" realm ":" password)`).
	 * @param string $username the username from the `Authorization` header (original case)
	 * @param string $realm the Digest realm
	 * @param string $algorithm a PHP {@see hash()} algorithm name: `'sha256'` or `'md5'`
	 * @return ?string the hex HA1 token, or `null` when the user is unknown or
	 *   the password mode is not `Clear`
	 */
	public function getDigestHa1(string $username, string $realm, string $algorithm): ?string
	{
		if ($this->getPasswordMode() !== TUserManagerPasswordMode::Clear) {
			return null;
		}
		$users = $this->getUsers();
		$lower = strtolower($username);
		if (!isset($users[$lower])) {
			return null;
		}
		return hash($algorithm, $username . ':' . $realm . ':' . (string) $users[$lower]);
	}

	/**
	 * Returns the per-user role assignments.
	 *
	 * Each entry maps a lowercase username to a flat list of role names in
	 * their canonical (first-seen) casing.  Internal storage is lowercase to
	 * keep dedup and lookup case-insensitive; this getter projects each
	 * stored lowercase name back through {@see $_roleCanonical} so callers
	 * see the original declared casing (`'Administrator'`, not
	 * `'administrator'`).
	 * @return array<string,list<string>> map of lowercase username to
	 *   canonical-case role list.
	 */
	public function getRoles()
	{
		$out = [];
		foreach ($this->getRolesDirect() as $lname => $lowerRoles) {
			$out[$lname] = $this->_canonicalizeRoles($lowerRoles);
		}
		return $out;
	}

	/**
	 * Replaces the per-user role assignments with the given map.
	 * @param array $value role lists in internal-lowercase form (see
	 *   {@see $_roles}); intended for use by {@see loadUserDataFromPhp()} only.
	 * @since 4.4.0
	 */
	protected function setRolesDirect(array $value): void
	{
		$this->_roles = $value;
	}

	/**
	 * Returns the raw internal `$_roles` storage (lowercase role names),
	 * without the canonical-case projection that {@see getRoles()} applies.
	 * Intended for {@see loadUserDataFromPhp()} and subclasses that need to
	 * inspect or mutate the internal form.
	 * @return array<string,list<string>> map of lowercase username to
	 *   lowercase role-name list.
	 * @since 4.4.0
	 */
	protected function getRolesDirect(): array
	{
		return $this->_roles;
	}

	/**
	 * Projects a list of lowercase role names back through
	 * {@see $_roleCanonical} to canonical (first-seen) casings.  Used by
	 * {@see getRoles()} and {@see getUser()} to convert internal storage to
	 * public-facing form.
	 * @param list<string> $lowerRoles role names in their lowercase storage form.
	 * @return list<string> the same names in their canonical casings.
	 * @since 4.4.0
	 */
	private function _canonicalizeRoles(array $lowerRoles): array
	{
		$canonical = $this->getRoleCanonicalDirect();
		return array_map(fn ($r) => $canonical[$r] ?? $r, $lowerRoles);
	}

	/**
	 * Returns the extra per-user properties that have been loaded from configuration.
	 *
	 * Each key is a lowercase username; each value is an associative array of
	 * property name to string value, matching the extra attributes declared on
	 * the corresponding `<user>` element (or PHP array entry).
	 * @return array<string,array<string,string>> map of username to extra property map.
	 * @since 4.4.0
	 */
	public function getUserProperties(): array
	{
		return $this->_userProperties;
	}

	/**
	 * Replaces the extra per-user property map.
	 * @param array<string,array<string,string>> $value map of username to extra property map.
	 * @since 4.4.0
	 */
	protected function setUserPropertiesDirect(array $value): void
	{
		$this->_userProperties = $value;
	}

	/**
	 * Direct accessor for the guest-default role list (lowercase storage form).
	 * Companion to the `$_guestRoles` private property; canonicalization to
	 * first-seen casing is handled at the {@see getUser()} call site.
	 * @return list<string> lowercase role names applied to every guest user.
	 * @since 4.4.0
	 */
	protected function getGuestRolesDirect(): array
	{
		return $this->_guestRoles;
	}

	/**
	 * Replaces the guest-default role list.
	 * @param list<string> $value lowercase role names; intended for
	 *   {@see loadUserDataFromPhp()} only.
	 * @since 4.4.0
	 */
	protected function setGuestRolesDirect(array $value): void
	{
		$this->_guestRoles = $value;
	}

	/**
	 * Direct accessor for the guest-default extra-properties map.  Each entry
	 * is a property name → value pair applied to every guest user instance
	 * returned by {@see getUser(null)}.
	 * @return array<string,string> extra-property map for the guest user.
	 * @since 4.4.0
	 */
	protected function getGuestPropertiesDirect(): array
	{
		return $this->_guestProperties;
	}

	/**
	 * Replaces the guest-default extra-properties map.
	 * @param array<string,string> $value extra-property map; intended for
	 *   {@see loadUserDataFromPhp()} only.
	 * @since 4.4.0
	 */
	protected function setGuestPropertiesDirect(array $value): void
	{
		$this->_guestProperties = $value;
	}

	/**
	 * Direct accessor for the lowercase → canonical-casing lookup map that
	 * {@see getRoles()} / {@see getUser()} project against.  First-seen casing
	 * for each role is recorded during config load.
	 * @return array<string,string> lookup from lowercase role name to canonical.
	 * @since 4.4.0
	 */
	protected function getRoleCanonicalDirect(): array
	{
		return $this->_roleCanonical;
	}

	/**
	 * Replaces the lowercase → canonical-casing role lookup map.
	 * @param array<string,string> $value lowercase → canonical map; intended
	 *   for {@see loadUserDataFromPhp()} only.
	 * @since 4.4.0
	 */
	protected function setRoleCanonicalDirect(array $value): void
	{
		$this->_roleCanonical = $value;
	}

	/**
	 * Returns the fully-qualified user class name used to instantiate users.
	 * @return string the user class name. Defaults to {@see TUser}::class.
	 * @since 4.4.0
	 */
	public function getUserClass(): string
	{
		return $this->_userClass;
	}

	/**
	 * Sets the class to instantiate for each user.
	 *
	 * The value may be a PHP FQN, a Prado3 dot-notation string, or a short
	 * class name registered in the class map.  The name is resolved and
	 * validated against {@see TUser} during {@see init()}.
	 * @param string $value the user class name.
	 * @since 4.4.0
	 */
	public function setUserClass(string $value): static
	{
		$this->assertUninitialized('UserClass');
		$this->setUserClassDirect($value);
		return $this;
	}

	/**
	 * Stores the user class name without validation or the init-time lock.
	 *
	 * Companion direct setter to {@see setUserClass()}.  Used by the constructor
	 * and by {@see init()} to record the resolved class once it has been
	 * validated against {@see TUser}.
	 * @param string $value the user class name.
	 * @since 4.4.0
	 */
	protected function setUserClassDirect(string $value): void
	{
		$this->_userClass = $value;
	}

	/**
	 * Returns the external user/role data file, resolved to an absolute path.
	 * @return ?string the full path to the file storing user/role information,
	 *   null when no file is configured.
	 */
	public function getUserFile()
	{
		return $this->_userFile;
	}

	/**
	 * Sets the external file from which user/role information is loaded.
	 *
	 * The value is given in namespace (dot) format and must resolve to an
	 * existing file. The file format is XML whose content mirrors the user/role
	 * block in the application configuration.
	 * @param string $value user/role data file path in namespace format.
	 * @throws TInvalidOperationException if the module is already initialized.
	 * @throws TConfigurationException if the file is not in proper namespace format.
	 * @return static this instance.
	 */
	public function setUserFile($value)
	{
		$this->assertUninitialized('UserFile');
		if (($path = Prado::getPathOfNamespace($value, $this->getApplication()->getConfigurationFileExt())) === null || !is_file($path)) {
			throw new TConfigurationException('usermanager_userfile_invalid', $value);
		}
		$this->_userFile = $path;
		return $this;
	}

	/**
	 * Returns the name assigned to guest users.
	 * @return string guest name, defaults to 'Guest'.
	 */
	public function getGuestName()
	{
		return $this->_guestName;
	}

	/**
	 * Sets the name used for guest users.
	 * @param string $value name to be used for guest users.
	 * @return static this instance.
	 */
	public function setGuestName($value)
	{
		$this->_guestName = $value;
		return $this;
	}

	/**
	 * Returns the password storage mode.
	 *
	 * The value is the canonical constant NAME (`'SHA1'`, `'Bcrypt'`, …), not
	 * the backing enum value.
	 * @return TUserManagerPasswordMode how the password is stored. Defaults to TUserManagerPasswordMode::SHA1.
	 */
	public function getPasswordMode()
	{
		return $this->_passwordMode;
	}

	/**
	 * Sets the password storage mode.
	 *
	 * The value is stored as the canonical constant NAME (`'MD5'`, `'SHA1'`, …)
	 * via {@see TPropertyValue::ensureEnum()}; the backing VALUE is resolved on
	 * demand inside {@see validateUser()} so the storage stays self-describing.
	 * @param TUserManagerPasswordMode $value how the password is stored.
	 * @return static this instance.
	 */
	public function setPasswordMode($value)
	{
		$this->_passwordMode = TPropertyValue::ensureEnum($value, TUserManagerPasswordMode::class);
		return $this;
	}

	/**
	 * Returns every distinct role name loaded from the configuration, in
	 * first-seen canonical casing and in encounter order.  Combines roles
	 * from `<user roles="...">` entries, `<role name="...">` entries, and
	 * the `isguest` guest entry; dedup is case-insensitive (`'Admin'` and
	 * `'admin'` collapse to one), built incrementally during
	 * {@see loadUserDataFromPhp()} so the value is ready by the time
	 * {@see init()} returns.
	 * @return list<string> distinct role names (canonical casing).
	 * @since 4.4.0
	 */
	public function getUniqueRoles(): array
	{
		return array_values($this->getRoleCanonicalDirect());
	}

	/**
	 * Validates if the username and password are correct.
	 *
	 * All comparisons are performed in constant time to prevent timing-based
	 * side-channel attacks.  Hash modes (MD5, SHA1, sha256, sha384, sha512) and
	 * Clear mode use {@see hash_equals()}, while the modern password-hashing modes
	 * (Bcrypt, Argon2i, Argon2id) use {@see password_verify()}, which is also
	 * timing-safe by design.
	 * @param string $username user name
	 * @param string $password password
	 * @return bool true if validation is successful, false otherwise.
	 */
	public function validateUser($username, #[\SensitiveParameter] $password)
	{
		$username = strtolower($username);
		$users = $this->getUsers();
		if (!isset($users[$username]) || !is_string($password)) {
			return false;
		}
		$storedPassword = (string) $users[$username];

		$mode = TPropertyValue::ensureEnumValue($this->getPasswordMode(), TUserManagerPasswordMode::class);
		switch ($mode) {
			case TUserManagerPasswordMode::MD5:
				return hash_equals($storedPassword, md5($password));
			case TUserManagerPasswordMode::SHA1:
				return hash_equals($storedPassword, sha1($password));
			case TUserManagerPasswordMode::sha256:
				return hash_equals($storedPassword, hash('sha256', $password));
			case TUserManagerPasswordMode::sha384:
				return hash_equals($storedPassword, hash('sha384', $password));
			case TUserManagerPasswordMode::sha512:
				return hash_equals($storedPassword, hash('sha512', $password));
			case TUserManagerPasswordMode::Bcrypt:
			case TUserManagerPasswordMode::Argon2i:
			case TUserManagerPasswordMode::Argon2id:
				return password_verify($password, $storedPassword);
			case TUserManagerPasswordMode::Clear:
			default:
				return hash_equals($storedPassword, $password);
		}
	}

	/**
	 * Returns a user instance given the user name.
	 *
	 * The returned object is an instance of the class configured via
	 * {@see setUserClass UserClass}.  Extra per-user properties loaded from
	 * configuration are applied to the instance before it is returned.
	 *
	 * When `$username` is `null` a guest user is returned.  If a guest-configuration
	 * entry (an `isguest=true` user entry) was loaded, its roles and extra properties
	 * are applied to the guest instance after {@see TUser::setIsGuest()} resets its
	 * state.  The guest name comes from that entry's `name` attribute when present;
	 * otherwise the module {@see getGuestName GuestName} is used.
	 * @param ?string $username user name, null if it is a guest.
	 * @return ?TUser the user instance, null if the specified username is not in the user database.
	 */
	public function getUser($username = null)
	{
		$class = $this->getUserClass();
		if ($username === null) {
			$user = new $class($this);
			$user->setIsGuest(true);
			$guestRoles = $this->getGuestRolesDirect();
			if (!empty($guestRoles)) {
				$user->setRoles($this->_canonicalizeRoles($guestRoles));
			}
			foreach ($this->getGuestPropertiesDirect() as $prop => $value) {
				$user->setSubProperty($prop, $value);
			}
			return $this->onFinalizeUser($user);
		}

		$username = strtolower($username);
		$users = $this->getUsers();
		if (!isset($users[$username])) {
			return null;
		}

		$user = new $class($this);
		$user->setName($username);
		$user->setIsGuest(false);
		$roles = $this->getRoles();
		if (isset($roles[$username])) {
			$user->setRoles($roles[$username]);
		}
		foreach ($this->getUserProperties()[$username] ?? [] as $prop => $value) {
			$user->setSubProperty($prop, $value);
		}
		return $this->onFinalizeUser($user);
	}

	/**
	 * Raises the `onFinalizeUser` event so attached handlers can adjust a user
	 * object after creation, before {@see getUser()} returns it.
	 * @param TUser $user the user to finalize
	 * @return TUser the finalized user
	 * @since 4.4.0
	 */
	public function onFinalizeUser($user)
	{
		$this->raiseEvent('onFinalizeUser', $this, $user);
		return $user;
	}

	/**
	 * Returns a user instance according to auth data stored in a cookie.
	 * The cookie value is the JSON `[username, token]` written by {@see saveUserToCookie()}.
	 * @param \Prado\Web\THttpCookie $cookie the cookie storing user authentication information
	 * @return ?TUser the user instance generated based on the cookie auth data, null if the cookie does not have valid auth data.
	 * @since 3.1.1
	 */
	public function getUserFromCookie($cookie)
	{
		$data = json_decode($cookie->getValue(), true);
		if (!is_array($data) || count($data) !== 2 || !is_string($data[0] ?? null) || !is_string($data[1] ?? null)) {
			return null;
		}
		[$username, $token] = $data;
		if (isset($this->getUsers()[$username]) && hash_equals($this->generateCookieToken($username), $token)) {
			return $this->getUser($username);
		}
		return null;
	}

	/**
	 * Saves user auth data into a cookie.
	 * @param \Prado\Web\THttpCookie $cookie the cookie to receive the user auth data.
	 * @since 3.1.1
	 */
	public function saveUserToCookie($cookie)
	{
		$user = $this->getApplication()->getUser();
		$username = strtolower($user->getName());
		if (isset($this->getUsers()[$username])) {
			$cookie->setValue(json_encode([$username, $this->generateCookieToken($username)]));
		}
	}

	/**
	 * Generates the auto-login token of a user.  The token is an HMAC of the username and
	 * password keyed by the security manager's
	 * {@see \Prado\Security\TSecurityManager::getCookieValidationKey() CookieValidationKey}.
	 * A password change invalidates the token.
	 * @param string $username the lowercase name of a user in the user database.
	 * @return string the auto-login token.
	 * @since 4.4.0
	 */
	protected function generateCookieToken(string $username): string
	{
		$securityManager = $this->getApplication()->getSecurityManager();
		return hash_hmac($securityManager->getHashAlgorithm(), $username . "\0" . $this->getUsers()[$username], $securityManager->getCookieValidationKey());
	}
}
