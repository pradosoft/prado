<?php

/**
 * TDbUserManagerUserDefaultsTest
 *
 * Comprehensive unit tests for {@see \Prado\Security\TDbUserManager}.
 *
 * Design notes
 * ------------
 * • TDbUserManagerTestable subclasses TDbUserManager and overrides
 *   getApplication() to return a TDbUserManagerMockApplication, eliminating the need
 *   for a live PRADO service registry.
 * • Reflection helpers on TDbUserManagerTestable let tests inject
 *   _userFactory and toggle _initialized without going through init().
 * • A concrete TDbUserTestStub (extends TDbUser) is used for the small
 *   set of tests that must exercise the real Prado::createComponent path
 *   (init success, getUser guest path).
 * • All database-layer classes (TDataSourceConfig, TDbConnection) are
 *   mocked; no connection is ever established.
 *
 * Changelog vs previous version
 * ------------------------------
 * • Reflection references updated: $_conn → $_dbConnection,
 *   $_connID → $_connectionID (field renames in TDbUserManager v4).
 * • Section 4 added: assertUserFactory() guard — verifies
 *   TInvalidOperationException is thrown when the factory is null.
 * • Section 13 added: connection exception key override methods —
 *   verifies getConnectionInvalidExceptionKey() and
 *   getConnectionRequiredExceptionKey() return the 'dbusermanager_*'
 *   keys so that the messages defined in messages.txt are reachable.
 * • Tests 12 corrected: assertions now use the correct
 *   'dbusermanager_connectionid_invalid' / 'dbusermanager_connectionid_required'
 *   keys (previously asserted the wrong 'dbpluginmodule_connectionid_*' keys).
 * • TDbUserTestStub and makeFactoryMock() cleaned up: removed
 *   getUniqueRoles() and getUniqueRoleCount() which were removed from
 *   TDbUser when role management moved to the Security\Roles subsystem.
 *
 * @requires PHPUnit >= 10.0
 */

namespace Prado\Test\Unit\Security;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Prado\Security\TDbUserManager;
use Prado\Security\TDbUser;
use Prado\Security\TUser;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Data\TDataSourceConfig;
use Prado\Data\TDbConnection;
use Prado\Web\THttpCookie;

// ====================================================================
// Concrete TDbUser stub
// Extends TDbUser so that the instanceof check in init() passes.
// All abstract methods return safe, do-nothing defaults.
// Constructor signature mirrors TDbUser(TUserManager $manager).
// ====================================================================

class TDbUserTestStub extends TDbUser
{
	/** @inheritdoc */
	public function createUser($username): ?TDbUser
	{
		return null;
	}

	/** @inheritdoc */
	public function validateUser($username, $password): bool
	{
		return false;
	}
}

// ====================================================================
// TDbUser stub that also has an email property, used to exercise
// the user-defaults feature (applyUserDefaults / _userDefaults).
// createUser() returns null — tests that need a real user object from
// the factory inject a PHPUnit mock via injectFactory().
// ====================================================================

class TDbUserWithEmailStub extends TDbUser
{
	private string $_email = '';

	public function getEmail(): string
	{
		return $this->_email;
	}

	public function setEmail(string $value): void
	{
		$this->_email = $value;
	}

	/** @inheritdoc */
	public function createUser($username): ?TDbUser
	{
		return null;
	}

	/** @inheritdoc */
	public function validateUser($username, $password): bool
	{
		return false;
	}
}

// ====================================================================
// A class that is NOT a TDbUser — used to trigger the
// TInvalidDataTypeException path inside init().
// ====================================================================

class TDbUserManagerNotADbUser
{
	/** Must accept the same constructor arg that Prado::createComponent passes. */
	public function __construct($manager) {}
}

// ====================================================================
// Minimal application stub
// ====================================================================

/**
 * Provides the surface of TApplication that TDbUserManager actually uses:
 *   getModule(id), getParameters(), getUser(), getConfigurationType().
 */
class TDbUserManagerMockApplication
{
	private array              $modules    = [];
	private TDbUserManagerMockParameterList  $parameters;
	private mixed              $currentUser = null;
	private string             $configurationType = \Prado\TApplication::CONFIG_TYPE_PHP;

	public function __construct()
	{
		$this->parameters = new TDbUserManagerMockParameterList();
	}

	public function getModule(string $id): mixed
	{
		return $this->modules[$id] ?? null;
	}

	public function registerModule(string $id, object $module): void
	{
		$this->modules[$id] = $module;
	}

	public function getParameters(): TDbUserManagerMockParameterList
	{
		return $this->parameters;
	}

	public function getUser(): mixed
	{
		return $this->currentUser;
	}

	public function getRuntimePath(): ?string
	{
		return null;
	}

	public function setCurrentUser(mixed $user): void
	{
		$this->currentUser = $user;
	}

	/** Returns the simulated configuration type (PHP by default). */
	public function getConfigurationType(): string
	{
		return $this->configurationType;
	}

	/** Let individual tests switch the configuration type. */
	public function setConfigurationType(string $type): void
	{
		$this->configurationType = $type;
	}

	/**
	 * TDbPropertiesTrait::createDbConnection() calls isa(\Prado\TApplication::class)
	 * on the application object to decide whether to use it for module lookup.
	 * TDbUserManagerMockApplication acts as a TApplication substitute, so we return true for that
	 * class and fall back to a normal instanceof check for everything else.
	 */
	public function isa(string $className): bool
	{
		return $this instanceof $className || $className === \Prado\TApplication::class;
	}
}

/**
 * Minimal parameter list stub implementing the three methods TDbUserManager calls.
 */
class TDbUserManagerMockParameterList
{
	private array $params = [];

	public function set(string $key, mixed $value): void
	{
		$this->params[$key] = $value;
	}

	public function contains(string $key): bool
	{
		return array_key_exists($key, $this->params);
	}

	public function itemAt(string $key): mixed
	{
		return $this->params[$key] ?? null;
	}
}

// ====================================================================
// Testable subclass
// ====================================================================

/**
 * TDbUserManagerTestable
 *
 * • Overrides getApplication() → TDbUserManagerMockApplication (avoids PRADO service registry).
 * • Exposes protected methods via public wrappers.
 * • Provides reflection helpers for injecting private state.
 *
 * Reflection field names kept in sync with TDbUserManager private fields:
 *   _userFactory, _initialized, _dbConnection, _connectionID
 */
class TDbUserManagerTestable extends TDbUserManager
{
	public TDbUserManagerMockApplication $mockApp;

	public function __construct()
	{
		$this->mockApp = new TDbUserManagerMockApplication();
	}

	// ------------------------------------------------------------------
	// Override the application getter
	// ------------------------------------------------------------------

	public function getApplication(): TDbUserManagerMockApplication
	{
		return $this->mockApp;
	}

	// ------------------------------------------------------------------
	// Reflection helpers
	// ------------------------------------------------------------------

	/**
	 * Inject a factory directly into _userFactory, bypassing init().
	 * Lets individual tests set precise mock expectations without running
	 * the real init() code path.
	 */
	public function injectFactory(TDbUser $factory): void
	{
		$prop = new \ReflectionProperty(TDbUserManager::class, '_userFactory');
		$prop->setAccessible(true);
		$prop->setValue($this, $factory);
	}

	/**
	 * Mark the module as initialized so post-init guards activate and
	 * property locks engage.
	 */
	public function markInitialized(): void
	{
		$this->setInitializedFlag(true);
	}

	/**
	 * Reset the module to its pre-init state so setters that are locked
	 * post-init can be called again.
	 */
	public function markUninitialized(): void
	{
		$this->setInitializedFlag(false);
	}

	private function setInitializedFlag(bool $value): void
	{
		$prop = new \ReflectionProperty(TDbUserManager::class, '_initialized');
		$prop->setAccessible(true);
		$prop->setValue($this, $value);
	}

	// ------------------------------------------------------------------
	// Protected method exposure
	// ------------------------------------------------------------------

	public function exposedCreateDbConnection(string $id): TDbConnection
	{
		return $this->createDbConnection($id);
	}

	public function exposedGetConnectionInvalidExceptionKey(): string
	{
		return $this->getConnectionInvalidExceptionKey();
	}

	public function exposedGetConnectionRequiredExceptionKey(): string
	{
		return $this->getConnectionRequiredExceptionKey();
	}

	public function exposedGetIsInitialized(): bool
	{
		return $this->getIsInitialized();
	}

	public function exposedMarkInitialized(): void
	{
		$this->markInitialized();
	}

	public function exposedAssertUninitialized(string $property): void
	{
		$this->assertUninitialized($property);
	}

	public function exposedGetSqliteDatabaseName(): ?string
	{
		return $this->getSqliteDatabaseName();
	}
}

// ====================================================================
// Test case
// ====================================================================

class TDbUserManagerUserDefaultsTest extends TestCase
{
	// The fully-initialized manager used by most tests.
	private TDbUserManagerTestable $manager;

	// Default factory mock wired into $this->manager.
	private TDbUser|MockObject $factoryMock;

	// ------------------------------------------------------------------
	// setUp / helpers
	// ------------------------------------------------------------------

	protected function setUp(): void
	{
		$this->manager     = new TDbUserManagerTestable();
		$this->factoryMock = $this->makeFactoryMock();

		// Most tests need an initialized manager with a controllable factory.
		$this->manager->setUserClass(TDbUserTestStub::class);
		$this->manager->injectFactory($this->factoryMock);
		$this->manager->markInitialized();
	}

	/**
	 * Build a PHPUnit mock for TDbUser with the full method surface used by
	 * TDbUserManager.  Additional methods can be passed if a test needs them.
	 *
	 * @return TDbUser&MockObject
	 */
	private function makeFactoryMock(array $extra = []): TDbUser|MockObject
	{
		$methods = array_unique(array_merge(
			[
				'validateUser',
				'createUser',
				'createUserFromCookie',
				'saveUserToCookie',
			],
			$extra
		));

		return $this->getMockBuilder(TDbUser::class)
					->disableOriginalConstructor()
					->onlyMethods($methods)
					->getMock();
	}

	/**
	 * Return a fresh, uninitialized testable manager with no factory injected.
	 */
	private function freshManager(): TDbUserManagerTestable
	{
		return new TDbUserManagerTestable();
	}

	/**
	 * Build a TDataSourceConfig mock that only stubs getDbConnection().
	 *
	 * createMock() mocks every method including deactivateDbConnection(), whose
	 * `static` return type causes PHPUnit's ReturnValueGenerator to recursively
	 * instantiate new mocks, each of which triggers __destruct() → infinite loop.
	 * Restricting to onlyMethods(['getDbConnection']) lets deactivateDbConnection()
	 * fall through to the real implementation, which safely returns $this.
	 *
	 * @return TDataSourceConfig&\PHPUnit\Framework\MockObject\MockObject
	 */
	private function makeDataSourceMock(): TDataSourceConfig|\PHPUnit\Framework\MockObject\MockObject
	{
		return $this->getMockBuilder(TDataSourceConfig::class)
					->disableOriginalConstructor()
					->onlyMethods(['getDbConnection'])
					->getMock();
	}

	/**
	 * Attach an onFinalizeUser handler that captures its arguments.
	 * Returns a stdClass; check ->called, ->sender, ->user.
	 *
	 * stdClass is used instead of an array because PHP closures receive
	 * objects by handle, so modifications inside the closure are visible
	 * through the returned reference without needing a by-ref capture.
	 * An array would be returned by value, giving the caller a stale copy
	 * that never reflects changes made when the event fires.
	 */
	private function attachFinalizeCapture(TDbUserManagerTestable $mgr): \stdClass
	{
		$captured         = new \stdClass();
		$captured->sender = null;
		$captured->user   = null;
		$captured->called = false;

		$mgr->onFinalizeUser[] = function ($sender, $user) use ($captured): void {
			$captured->sender = $sender;
			$captured->user   = $user;
			$captured->called = true;
		};
		return $captured;
	}

	// ==================================================================
	// 1. Default property values
	// ==================================================================

	public function testGetUserClassDefaultIsEmptyString(): void
	{
		$this->assertSame('', $this->freshManager()->getUserClass());
	}

	public function testGetGuestNameDefaultIsGuest(): void
	{
		$this->assertSame('Guest', $this->freshManager()->getGuestName());
	}

	public function testGetConnectionIDDefaultIsEmptyString(): void
	{
		$this->assertSame('', $this->freshManager()->getConnectionID());
	}

	// ==================================================================
	// 2. Property setters / getters (pre-init)
	// ==================================================================

	public function testSetGetUserClass(): void
	{
		$m = $this->freshManager();
		$m->setUserClass('My\\App\\User');
		$this->assertSame('My\\App\\User', $m->getUserClass());
	}

	public function testSetGetGuestName(): void
	{
		$this->manager->setGuestName('Anonymous');
		$this->assertSame('Anonymous', $this->manager->getGuestName());
	}

	public function testSetGetConnectionID(): void
	{
		$m = $this->freshManager();
		$m->setConnectionID('mydb');
		$this->assertSame('mydb', $m->getConnectionID());
	}

	// ==================================================================
	// 3. init() — exception paths and success
	//    These exercise the real Prado::createComponent code path.
	// ==================================================================

	public function testInitThrowsTConfigurationExceptionWhenUserClassIsEmpty(): void
	{
		$m = $this->freshManager();
		// userClass defaults to '' — init must throw before createComponent
		$this->expectException(TConfigurationException::class);
		$m->init(null);
	}

	public function testInitThrowsTInvalidDataTypeExceptionWhenClassIsNotTDbUser(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserManagerNotADbUser::class);
		$this->expectException(TInvalidDataTypeException::class);
		$m->init(null);
	}

	public function testUserClassIsPreservedAfterInit(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserTestStub::class);
		$m->init(null);
		$this->assertSame(TDbUserTestStub::class, $m->getUserClass());
	}

	// ==================================================================
	// 4. assertUserFactory() guard
	// ==================================================================

	public function testAssertUserFactoryThrowsWhenModuleIsNotInitialized(): void
	{
		// A fresh manager has no factory injected — assertUserFactory must throw.
		$m = $this->freshManager();
		$this->expectException(TInvalidOperationException::class);
		// validateUser delegates to assertUserFactory(), triggering the guard.
		$m->validateUser('alice', 'pass');
	}

	public function testAssertUserFactoryThrowsOnGetUserWhenNotInitialized(): void
	{
		$m = $this->freshManager();
		$this->expectException(TInvalidOperationException::class);
		$m->getUser('alice');
	}

	public function testAssertUserFactoryThrowsOnGetUserFromCookieWhenNotInitialized(): void
	{
		$m      = $this->freshManager();
		$cookie = $this->createMock(THttpCookie::class);
		$this->expectException(TInvalidOperationException::class);
		$m->getUserFromCookie($cookie);
	}

	// ==================================================================
	// 6. validateUser()
	// ==================================================================

	public function testValidateUserReturnsTrueWhenFactoryReturnsTrue(): void
	{
		$this->factoryMock->method('validateUser')->willReturn(true);
		$this->assertTrue($this->manager->validateUser('alice', 'correct'));
	}

	public function testValidateUserReturnsFalseWhenFactoryReturnsFalse(): void
	{
		$this->factoryMock->method('validateUser')->willReturn(false);
		$this->assertFalse($this->manager->validateUser('alice', 'wrong'));
	}

	public function testValidateUserForwardsUsernameAndPasswordToFactory(): void
	{
		$this->factoryMock
			->expects($this->once())
			->method('validateUser')
			->with($this->identicalTo('bob'), $this->identicalTo('s3cr3t'))
			->willReturn(true);

		$this->manager->validateUser('bob', 's3cr3t');
	}

	public function testValidateUserIsCalledExactlyOnce(): void
	{
		$this->factoryMock
			->expects($this->once())
			->method('validateUser')
			->willReturn(false);

		$this->manager->validateUser('x', 'y');
	}

	// ==================================================================
	// 7. getUser() — non-null username (found / not-found)
	// ==================================================================

	public function testGetUserWithUsernameCallsCreateUserOnFactory(): void
	{
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock
			->expects($this->once())
			->method('createUser')
			->with('alice')
			->willReturn($userMock);

		$this->manager->getUser('alice');
	}

	public function testGetUserWithUsernameReturnsUserFromFactory(): void
	{
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUser')->willReturn($userMock);

		$this->assertSame($userMock, $this->manager->getUser('alice'));
	}

	public function testGetUserFoundCallsOnFinalizeUserWithTheUser(): void
	{
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUser')->willReturn($userMock);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUser('alice');

		$this->assertTrue($captured->called);
		$this->assertSame($userMock, $captured->user);
	}

	public function testGetUserFoundPassesManagerAsSenderToOnFinalizeUser(): void
	{
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUser')->willReturn($userMock);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUser('alice');

		$this->assertSame($this->manager, $captured->sender);
	}

	public function testGetUserNotFoundReturnsNull(): void
	{
		$this->factoryMock->method('createUser')->willReturn(null);
		$this->assertNull($this->manager->getUser('nobody'));
	}

	public function testGetUserNotFoundDoesNotCallOnFinalizeUser(): void
	{
		$this->factoryMock->method('createUser')->willReturn(null);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUser('nobody');

		$this->assertFalse($captured->called,
			'onFinalizeUser must NOT fire when createUser returns null');
	}

	// ==================================================================
	// 8. getUser() — null username (guest path)
	//    These tests go through the real Prado::createComponent path.
	// ==================================================================

	public function testGetUserGuestReturnsNonNullUser(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserTestStub::class);
		$m->init(null);

		$this->assertNotNull($m->getUser(null));
	}

	public function testGetUserGuestSetsIsGuestToTrue(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserTestStub::class);
		$m->init(null);

		$this->assertTrue($m->getUser(null)->getIsGuest());
	}

	public function testGetUserGuestIsInstanceOfExpectedUserClass(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserTestStub::class);
		$m->init(null);

		$this->assertInstanceOf(TDbUserTestStub::class, $m->getUser(null));
	}

	public function testGetUserGuestCallsOnFinalizeUser(): void
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserTestStub::class);
		$m->init(null);

		$captured = $this->attachFinalizeCapture($m);
		$guest    = $m->getUser(null);

		$this->assertTrue($captured->called);
		$this->assertSame($guest, $captured->user);
	}

	// ==================================================================
	// 9. getUserFromCookie()
	// ==================================================================

	public function testGetUserFromCookieCallsCreateUserFromCookieWithCookie(): void
	{
		$cookie = $this->createMock(THttpCookie::class);
		$this->factoryMock
			->expects($this->once())
			->method('createUserFromCookie')
			->with($this->identicalTo($cookie))
			->willReturn(null);

		$this->manager->getUserFromCookie($cookie);
	}

	public function testGetUserFromCookieValidCookieReturnsUser(): void
	{
		$cookie   = $this->createMock(THttpCookie::class);
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUserFromCookie')->willReturn($userMock);

		$this->assertSame($userMock, $this->manager->getUserFromCookie($cookie));
	}

	public function testGetUserFromCookieValidCookieCallsOnFinalizeUser(): void
	{
		$cookie   = $this->createMock(THttpCookie::class);
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUserFromCookie')->willReturn($userMock);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUserFromCookie($cookie);

		$this->assertTrue($captured->called);
		$this->assertSame($userMock, $captured->user);
	}

	public function testGetUserFromCookieValidCookiePassesManagerAsSender(): void
	{
		$cookie   = $this->createMock(THttpCookie::class);
		$userMock = $this->createMock(TDbUser::class);
		$this->factoryMock->method('createUserFromCookie')->willReturn($userMock);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUserFromCookie($cookie);

		$this->assertSame($this->manager, $captured->sender);
	}

	public function testGetUserFromCookieInvalidCookieReturnsNull(): void
	{
		$cookie = $this->createMock(THttpCookie::class);
		$this->factoryMock->method('createUserFromCookie')->willReturn(null);

		$this->assertNull($this->manager->getUserFromCookie($cookie));
	}

	public function testGetUserFromCookieInvalidCookieDoesNotCallOnFinalizeUser(): void
	{
		$cookie = $this->createMock(THttpCookie::class);
		$this->factoryMock->method('createUserFromCookie')->willReturn(null);

		$captured = $this->attachFinalizeCapture($this->manager);
		$this->manager->getUserFromCookie($cookie);

		$this->assertFalse($captured->called,
			'onFinalizeUser must NOT fire when cookie resolves to null');
	}

	// ==================================================================
	// 10. saveUserToCookie()
	// ==================================================================

	public function testSaveUserToCookieDelegatesToTDbUserWhenAppUserIsTDbUser(): void
	{
		$cookie   = $this->createMock(THttpCookie::class);
		$userMock = $this->createMock(TDbUser::class);
		$userMock->expects($this->once())
				 ->method('saveUserToCookie')
				 ->with($this->identicalTo($cookie));

		$this->manager->mockApp->setCurrentUser($userMock);
		$this->manager->saveUserToCookie($cookie);
	}

	public function testSaveUserToCookieDoesNothingWhenAppUserIsBaseUser(): void
	{
		$cookie    = $this->createMock(THttpCookie::class);
		$nonDbUser = $this->createMock(TUser::class);
		// TUser has no saveUserToCookie; if it were called the mock would error.
		$this->manager->mockApp->setCurrentUser($nonDbUser);

		$this->manager->saveUserToCookie($cookie);
		$this->assertTrue(true, 'No exception means correct short-circuit');
	}

	public function testSaveUserToCookieDoesNothingWhenAppUserIsNull(): void
	{
		$cookie = $this->createMock(THttpCookie::class);
		$this->manager->mockApp->setCurrentUser(null);

		$this->manager->saveUserToCookie($cookie);
		$this->assertTrue(true);
	}

	// ==================================================================
	// 11. onFinalizeUser() — event mechanics
	// ==================================================================

	public function testOnFinalizeUserFiresAttachedHandler(): void
	{
		$userMock = $this->createMock(TDbUser::class);
		$fired    = false;
		$this->manager->onFinalizeUser[] = function () use (&$fired): void {
			$fired = true;
		};

		$this->manager->onFinalizeUser($userMock);
		$this->assertTrue($fired);
	}

	public function testOnFinalizeUserPassesManagerAsSender(): void
	{
		$userMock       = $this->createMock(TDbUser::class);
		$receivedSender = null;
		$this->manager->onFinalizeUser[] = function ($sender) use (&$receivedSender): void {
			$receivedSender = $sender;
		};

		$this->manager->onFinalizeUser($userMock);
		$this->assertSame($this->manager, $receivedSender);
	}

	public function testOnFinalizeUserPassesUserAsParams(): void
	{
		$userMock     = $this->createMock(TDbUser::class);
		$receivedUser = null;
		$this->manager->onFinalizeUser[] = function ($sender, $user) use (&$receivedUser): void {
			$receivedUser = $user;
		};

		$this->manager->onFinalizeUser($userMock);
		$this->assertSame($userMock, $receivedUser);
	}

	public function testOnFinalizeUserFiresAllAttachedHandlers(): void
	{
		$userMock  = $this->createMock(TDbUser::class);
		$callCount = 0;
		$inc       = function () use (&$callCount): void { $callCount++; };

		$this->manager->onFinalizeUser[] = $inc;
		$this->manager->onFinalizeUser[] = $inc;
		$this->manager->onFinalizeUser[] = $inc;

		$this->manager->onFinalizeUser($userMock);
		$this->assertSame(3, $callCount);
	}

	// ==================================================================
	// 12. createDbConnection() — error message key regression tests
	//     These guard against re-introduction of the 'dbConnectionectionid'
	//     typo that appeared in the v4 source file.
	// ==================================================================

	public function testCreateDbConnectionInvalidModuleExceptionMessageKeyIsCorrect(): void
	{
		$this->manager->mockApp->registerModule('badmod', new \stdClass());
		try {
			$this->manager->exposedCreateDbConnection('badmod');
			$this->fail('Expected TConfigurationException was not thrown');
		} catch (TConfigurationException $e) {
			$this->assertStringNotContainsStringIgnoringCase(
				'dbConnectionectionid',
				$e->getErrorCode(),
				'Error key must not contain the doubled "ection" typo'
			);
			$this->assertSame('dbusermanager_connectionid_invalid', $e->getErrorCode());
		}
	}

	public function testCreateDbConnectionEmptyIdExceptionMessageKeyIsCorrect(): void
	{
		try {
			$this->manager->exposedCreateDbConnection('');
			$this->fail('Expected TConfigurationException was not thrown');
		} catch (TConfigurationException $e) {
			$this->assertStringNotContainsStringIgnoringCase(
				'dbConnectionectionid',
				$e->getErrorCode(),
				'Error key must not contain the doubled "ection" typo'
			);
			$this->assertSame('dbusermanager_connectionid_required', $e->getErrorCode());
		}
	}

	// ==================================================================
	// 16. createDbConnection() — routing logic
	// ==================================================================

	public function testCreateDbConnectionThrowsWhenConnectionIdIsEmpty(): void
	{
		$this->expectException(TConfigurationException::class);
		$this->manager->exposedCreateDbConnection('');
	}

	public function testCreateDbConnectionThrowsWhenModuleIdIsNotRegistered(): void
	{
		$this->expectException(TConfigurationException::class);
		$this->manager->exposedCreateDbConnection('nonexistent');
	}

	public function testCreateDbConnectionThrowsWhenModuleIsWrongType(): void
	{
		$this->manager->mockApp->registerModule('badmod', new \stdClass());
		$this->expectException(TConfigurationException::class);
		$this->manager->exposedCreateDbConnection('badmod');
	}

	public function testCreateDbConnectionReturnsTDbConnectionFromValidDataSource(): void
	{
		$connMock       = $this->createMock(TDbConnection::class);
		$datasourceMock = $this->makeDataSourceMock();
		$datasourceMock->method('getDbConnection')->willReturn($connMock);

		$this->manager->mockApp->registerModule('db', $datasourceMock);

		$this->assertSame($connMock, $this->manager->exposedCreateDbConnection('db'));
	}

	public function testCreateDbConnectionCallsGetDbConnectionOnDataSource(): void
	{
		$connMock       = $this->createMock(TDbConnection::class);
		$datasourceMock = $this->makeDataSourceMock();
		$datasourceMock->expects($this->once())
					   ->method('getDbConnection')
					   ->willReturn($connMock);

		$this->manager->mockApp->registerModule('db', $datasourceMock);
		$this->manager->exposedCreateDbConnection('db');
	}

	// ==================================================================
	// 17. getDbConnection() — public method
	// ==================================================================

	public function testGetDbConnectionSetsConnectionActiveOnFirstCall(): void
	{
		$connMock = $this->createMock(TDbConnection::class);
		// Track every call; __destruct → deactivateDbConnection() will also call setActive(false)
		// at test teardown, so we must not use expects($this->once()) here.
		$setActiveArgs = [];
		$connMock->method('setActive')->willReturnCallback(
			function (bool $active) use (&$setActiveArgs): void {
				$setActiveArgs[] = $active;
			}
		);

		$datasourceMock = $this->makeDataSourceMock();
		$datasourceMock->method('getDbConnection')->willReturn($connMock);

		// Use a fresh (uninitialized) manager so ConnectionID can be set.
		$m = $this->freshManager();
		$m->mockApp->registerModule('db', $datasourceMock);
		$m->setConnectionID('db');
		$m->getDbConnection();

		$this->assertContains(
			true,
			$setActiveArgs,
			'setActive(true) must be called the first time getDbConnection() is invoked'
		);
	}

	public function testGetDbConnectionReturnsSameInstanceOnSecondCall(): void
	{
		$connMock       = $this->createMock(TDbConnection::class);
		$connMock->method('setActive');

		$datasourceMock = $this->makeDataSourceMock();
		$datasourceMock->method('getDbConnection')->willReturn($connMock);

		$m = $this->freshManager();
		$m->mockApp->registerModule('db', $datasourceMock);
		$m->setConnectionID('db');

		$this->assertSame(
			$m->getDbConnection(),
			$m->getDbConnection()
		);
	}

	public function testGetDbConnectionCallsCreateDbConnectionOnlyOnce(): void
	{
		$connMock       = $this->createMock(TDbConnection::class);
		$connMock->method('setActive');

		$datasourceMock = $this->makeDataSourceMock();
		$datasourceMock->expects($this->once())
					   ->method('getDbConnection')
					   ->willReturn($connMock);

		$m = $this->freshManager();
		$m->mockApp->registerModule('db', $datasourceMock);
		$m->setConnectionID('db');

		$m->getDbConnection();
		$m->getDbConnection(); // second call — must use cache
	}

	public function testGetDbConnectionThrowsWhenConnectionIdIsEmpty(): void
	{
		// _connectionID defaults to '' → createDbConnection throws.
		$this->expectException(TConfigurationException::class);
		$this->manager->getDbConnection();
	}

	// ==================================================================
	// 13. Connection exception key override methods
	//     These confirm that the 'dbusermanager_connectionid_*' message
	//     keys defined in messages.txt are actually reachable through the
	//     TDbPropertiesTrait::createDbConnection() dispatch mechanism.
	// ==================================================================

	public function testGetConnectionInvalidExceptionKeyReturnsDbUserManagerKey(): void
	{
		$this->assertSame(
			'dbusermanager_connectionid_invalid',
			$this->manager->exposedGetConnectionInvalidExceptionKey()
		);
	}

	public function testGetConnectionRequiredExceptionKeyReturnsDbUserManagerKey(): void
	{
		$this->assertSame(
			'dbusermanager_connectionid_required',
			$this->manager->exposedGetConnectionRequiredExceptionKey()
		);
	}

	// ==================================================================
	// 14. User defaults — $_userDefaults feature
	//     Verifies hasUserDefaults(), getUserDefaults(), applyUserDefaults(),
	//     merge behaviour, invalid property guard, and XML config parsing.
	// ==================================================================

	/**
	 * Build a fresh manager whose UserClass is TDbUserWithEmailStub.
	 */
	private function freshEmailManager(): TDbUserManagerTestable
	{
		$m = $this->freshManager();
		$m->setUserClass(TDbUserWithEmailStub::class);
		return $m;
	}

	public function testHasUserDefaultsReturnsFalseWhenNoneConfigured(): void
	{
		$m = $this->freshEmailManager();
		$m->init(null);
		$this->assertFalse($m->hasUserDefaults());
	}

	public function testHasUserDefaultsReturnsTrueAfterPhpConfig(): void
	{
		$m = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);
		$this->assertTrue($m->hasUserDefaults());
	}

	public function testGetUserDefaultsEmptyWhenNotConfigured(): void
	{
		$m = $this->freshEmailManager();
		$m->init(null);
		$this->assertSame([], $m->getUserDefaults());
	}

	public function testGetUserDefaultsReturnsConfiguredValues(): void
	{
		$m = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);
		$defaults = $m->getUserDefaults();
		$this->assertArrayHasKey('email', $defaults);
		$this->assertSame('default@example.com', $defaults['email']);
	}

	public function testUserDefaultsReservedKeysAreStripped(): void
	{
		// 'name', 'password', 'roles' must be silently ignored.
		$m = $this->freshEmailManager();
		$m->init(['users' => [[
			'name'     => 'ignored',
			'password' => 'ignored',
			'roles'    => 'ignored',
			'email'    => 'kept@example.com',
		]]]);
		$defaults = $m->getUserDefaults();
		$this->assertArrayNotHasKey('name',     $defaults);
		$this->assertArrayNotHasKey('password', $defaults);
		$this->assertArrayNotHasKey('roles',    $defaults);
		$this->assertArrayHasKey('email',       $defaults);
	}

	public function testUserDefaultsMergeMultipleEntriesLaterWins(): void
	{
		$m = $this->freshEmailManager();
		$m->init(['users' => [
			['email' => 'first@example.com'],
			['email' => 'second@example.com'],
		]]);
		$this->assertSame('second@example.com', $m->getUserDefaults()['email']);
	}

	public function testUserDefaultsInvalidPropertyThrowsTConfigurationException(): void
	{
		$m = $this->freshEmailManager();
		$this->expectException(TConfigurationException::class);
		$m->init(['users' => [['nonexistentprop' => 'value']]]);
	}

	public function testUserDefaultsAppliedOnGetUserWithUsername(): void
	{
		$m = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);

		// The stub's createUser() returns null; override with a mock so we get a real object back.
		$userStub    = new TDbUserWithEmailStub($m);
		$factoryMock = $this->getMockBuilder(TDbUserWithEmailStub::class)
							->disableOriginalConstructor()
							->onlyMethods(['createUser'])
							->getMock();
		$factoryMock->method('createUser')->willReturn($userStub);
		$m->injectFactory($factoryMock);

		$user = $m->getUser('alice');
		$this->assertInstanceOf(TDbUserWithEmailStub::class, $user);
		$this->assertSame('default@example.com', $user->getEmail());
	}

	public function testUserDefaultsAppliedOnGetUserGuest(): void
	{
		// Guest path uses Prado::createComponent($userClass, $this) — no factory involved.
		$m = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);

		$guest = $m->getUser(null);
		$this->assertInstanceOf(TDbUserWithEmailStub::class, $guest);
		$this->assertSame('default@example.com', $guest->getEmail());
	}

	public function testUserDefaultsNotAppliedWhenGetUserReturnsNull(): void
	{
		// createUser returning null must not call applyUserDefaults.
		$m = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);

		$factoryMock = $this->getMockBuilder(TDbUserWithEmailStub::class)
							->disableOriginalConstructor()
							->onlyMethods(['createUser'])
							->getMock();
		$factoryMock->method('createUser')->willReturn(null);
		$m->injectFactory($factoryMock);

		$this->assertNull($m->getUser('nobody'));
	}

	public function testUserDefaultsAppliedOnGetUserFromCookie(): void
	{
		$m        = $this->freshEmailManager();
		$m->init(['users' => [['email' => 'default@example.com']]]);

		$userStub    = new TDbUserWithEmailStub($m);
		$factoryMock = $this->getMockBuilder(TDbUserWithEmailStub::class)
							->disableOriginalConstructor()
							->onlyMethods(['createUserFromCookie'])
							->getMock();
		$factoryMock->method('createUserFromCookie')->willReturn($userStub);
		$m->injectFactory($factoryMock);

		$cookie   = $this->createMock(THttpCookie::class);
		$returned = $m->getUserFromCookie($cookie);
		$this->assertSame('default@example.com', $returned->getEmail());
	}

	public function testUserDefaultsXmlConfigParsed(): void
	{
		// configXml2Php on TDbUserManager should extract <user> elements.
		$xml = new \Prado\Xml\TXmlDocument('1.0', 'utf8');
		$xml->loadFromString('<module><user email="xml@example.com" /></module>');

		$m = $this->freshEmailManager();
		$m->mockApp->setConfigurationType(\Prado\TApplication::CONFIG_TYPE_XML);
		$m->init($xml);

		$this->assertTrue($m->hasUserDefaults());
		$this->assertSame('xml@example.com', $m->getUserDefaults()['email']);
	}

	public function testUserDefaultsXmlConfigMultipleUsersMerge(): void
	{
		$xml = new \Prado\Xml\TXmlDocument('1.0', 'utf8');
		$xml->loadFromString('<module><user email="first@example.com" /><user email="second@example.com" /></module>');

		$m = $this->freshEmailManager();
		$m->mockApp->setConfigurationType(\Prado\TApplication::CONFIG_TYPE_XML);
		$m->init($xml);

		$this->assertSame('second@example.com', $m->getUserDefaults()['email']);
	}

	public function testUserDefaultsEmptyPhpUsersKeyIsNoOp(): void
	{
		// An explicit empty 'users' key must not crash and must leave defaults empty.
		$m = $this->freshEmailManager();
		$m->init(['users' => []]);
		$this->assertFalse($m->hasUserDefaults());
	}

	public function testUserDefaultsNonArrayUsersKeyIsNoOp(): void
	{
		$m = $this->freshEmailManager();
		$m->init(['users' => 'not-an-array']);
		$this->assertFalse($m->hasUserDefaults());
	}
}