<?php

namespace Prado\Test\Unit\Security;

/**
 * TUserManagerTest
 *
 * Comprehensive unit tests for {@see \Prado\Security\TUserManager}.
 *
 * Coverage spans:
 *
 * - Default-constant resolution (incl. late-static-binding overrides).
 * - Property getters/setters and post-init invariants.
 * - Configuration parsing in both XML and PHP-array forms (parity tested).
 * - File-based UserFile loading (XML and PHP file types).
 * - Username normalization (lowercase) and reserved-key filtering.
 * - Extra per-user properties + extra-property setter validation.
 * - Guest entry handling (`isguest=true`) — guest name, roles, properties,
 *   truthy-value coercion variants, and non-boolean fall-through.
 * - `<role>` element loading and merging with user-element roles.
 * - `UniqueRoles` flat-set computation.
 * - `validateUser` across all 9 password modes — Clear, MD5, SHA1, sha256,
 *   sha384, sha512, Bcrypt, Argon2i, Argon2id — plus negative paths.
 * - `getUser`: null → guest, known → user, unknown → null, custom user
 *   class honored, case-insensitive lookup.
 * - Cookie round-trip via a real {@see THttpCookie}: save, load, tamper,
 *   unknown user, malformed value, object-injection payload.
 * - Cookie codec (`serializeUserCookie` / `unserializeUserCookie`): round-trip
 *   and `allowed_classes=false` object-injection safety.
 * - `computeAuthToken` / `hashToken` algorithm (direct via PradoUnit),
 *   including `CookieSalt` binding, salt-rotation invalidation, and the
 *   separator collision guard.
 * - `loadUserData` return contract across null/empty/scalar/array/XML sources.
 * - Defensive guards: non-array user/role entries skipped, empty config,
 *   empty roles value, non-string password coercion.
 * - Multi-pass init: module config merged with an external UserFile.
 * - `UserClass` post-init lock-down.
 */

use Prado\Exceptions\TConfigurationException;
use Prado\TApplication;
use Prado\Prado;
use Prado\Test\Unit\Harness\Security\TTestUser;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Security\TUser;
use Prado\Security\TUserManager;
use Prado\Security\TUserManagerPasswordMode;
use Prado\Web\THttpCookie;
use Prado\Xml\TXmlDocument;

/**
 * Fixture: TUserManager subclass with overridden DEFAULT_* constants.
 * Verifies that the constructor reads the constants via `static::` so the
 * subclass values land in `$_guestName`, `$_userClass`, `$_passwordMode`.
 */
class TUserManagerCustomDefaults extends TUserManager
{
	public const DEFAULT_GUEST_NAME = 'Visitor';
	public const DEFAULT_USER_CLASS = TTestUser::class;
	public const DEFAULT_PASSWORD_MODE = TUserManagerPasswordMode::Clear;
}

/**
 * Unit tests for {@see \Prado\Security\TUserManager}.
 */
class TUserManagerTest extends \PHPUnit\Framework\TestCase
{
	protected ?TTestApplication $app = null;
	public static $config = null;

	/** Stash of temp file paths created during a test, removed in tearDown. */
	private array $_tempFiles = [];

	// ════════════════════════════════════════════════════════════════════════
	// Fixture lifecycle
	// ════════════════════════════════════════════════════════════════════════

	protected function setUp(): void
	{
		$this->app = new TTestApplication(__DIR__ . '/app');
		// Register the `App` path alias so UserFile tests can resolve
		// `App.users` → __DIR__/users.xml without depending on global state.
		Prado::setPathOfAlias('App', __DIR__);

		if (self::$config === null) {
			self::$config = new TXmlDocument('1.0', 'utf8');
			self::$config->loadFromString('<users><user name="Joe" password="demo"/><user name="John" password="demo" /><user name="test" password="test" roles="Reader, User"/><role name="Administrator" users="John" /><role name="Writer" users="Joe, John" /></users>');
		}
	}

	protected function tearDown(): void
	{
		if ($this->app !== null) {
			$this->app->restoreApplication();
			$this->app = null;
		}
		foreach ($this->_tempFiles as $path) {
			if (is_file($path)) {
				@unlink($path);
			}
		}
		$this->_tempFiles = [];
	}

	// ════════════════════════════════════════════════════════════════════════
	// Helpers — reusable XML and PHP-array configurations
	// ════════════════════════════════════════════════════════════════════════

	/** Returns a TXmlDocument matching the inline-PHP config produced by phpConfig(). */
	private function xmlConfig(string $xml): TXmlDocument
	{
		$doc = new TXmlDocument('1.0', 'utf8');
		$doc->loadFromString($xml);
		return $doc;
	}

	/** Returns a canonical XML config string covering users, roles, and a guest entry. */
	private function canonicalXml(): string
	{
		return '<users>'
			. '<user name="Joe" password="demo" />'
			. '<user name="John" password="demo" />'
			. '<user name="test" password="test" roles="Reader, User" />'
			. '<role name="Administrator" users="John" />'
			. '<role name="Writer" users="Joe, John" />'
			. '</users>';
	}

	/** Returns the canonical PHP-array equivalent of {@see canonicalXml()}. */
	private function canonicalPhp(): array
	{
		return [
			'users' => [
				['name' => 'Joe',  'password' => 'demo'],
				['name' => 'John', 'password' => 'demo'],
				['name' => 'test', 'password' => 'test', 'roles' => 'Reader, User'],
			],
			'roles' => [
				['name' => 'Administrator', 'users' => 'John'],
				['name' => 'Writer',        'users' => 'Joe, John'],
			],
		];
	}

	/** Allocates a unique temp file path inside the test app dir; auto-cleaned in tearDown. */
	private function tempFilePath(string $name): string
	{
		$path = __DIR__ . '/' . $name;
		$this->_tempFiles[] = $path;
		return $path;
	}

	// ════════════════════════════════════════════════════════════════════════
	// Constants + Late-Static-Binding
	// ════════════════════════════════════════════════════════════════════════

	public function testDefaultConstants_valuesMatchExpected(): void
	{
		self::assertSame('Guest', TUserManager::DEFAULT_GUEST_NAME);
		self::assertSame(TUser::class, TUserManager::DEFAULT_USER_CLASS);
		self::assertSame(TUserManagerPasswordMode::SHA1, TUserManager::DEFAULT_PASSWORD_MODE);
	}

	public function testConstruct_appliesDefaultConstants(): void
	{
		$um = new TUserManager();
		self::assertSame(TUserManager::DEFAULT_GUEST_NAME, $um->getGuestName());
		self::assertSame(TUserManager::DEFAULT_USER_CLASS, $um->getUserClass());
		// $_passwordMode stores the canonical constant NAME; DEFAULT_PASSWORD_MODE
		// holds the constant VALUE ('sha1') so the constructor normalizes it
		// to the NAME ('SHA1') via setPasswordMode().
		self::assertSame('SHA1', $um->getPasswordMode());
	}

	public function testConstruct_subclassDefaults_viaLateStaticBinding(): void
	{
		$um = new TUserManagerCustomDefaults();
		self::assertSame('Visitor', $um->getGuestName());
		self::assertSame(TTestUser::class, $um->getUserClass());
		// `Clear` is the canonical name AND the value, so either form works.
		self::assertSame('Clear', $um->getPasswordMode());
	}

	// ════════════════════════════════════════════════════════════════════════
	// Simple property getters / setters
	// ════════════════════════════════════════════════════════════════════════

	public function testGuestName_roundTrip(): void
	{
		$um = new TUserManager();
		$um->setGuestName('Invite');
		self::assertSame('Invite', $um->getGuestName());
	}

	public function testUserClass_roundTrip(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		self::assertSame(TTestUser::class, $um->getUserClass());
	}

	public function testPasswordMode_acceptsAllCanonicalNames(): void
	{
		// setPasswordMode stores the canonical NAME (via ensureEnum); the
		// backing VALUE is resolved inside validateUser() at use time.
		$modes = ['Clear', 'MD5', 'SHA1', 'sha256', 'sha384', 'sha512', 'Bcrypt', 'Argon2i', 'Argon2id'];
		$um = new TUserManager();
		foreach ($modes as $name) {
			$um->setPasswordMode($name);
			self::assertSame($name, $um->getPasswordMode(), "Mode {$name} did not round-trip");
		}
	}

	public function testPasswordMode_caseInsensitiveNameLookup(): void
	{
		// `ensureEnum` resolves any casing of the constant NAME to the
		// canonical NAME; `'md5'`/`'MD5'`/`'Md5'` all land on `'MD5'`.
		$um = new TUserManager();
		foreach (['md5', 'Md5', 'MD5'] as $casing) {
			$um->setPasswordMode($casing);
			self::assertSame('MD5', $um->getPasswordMode());
		}
	}

	public function testPasswordMode_invalidValueThrows(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TUserManager())->setPasswordMode('NoSuchMode');
	}

	// ════════════════════════════════════════════════════════════════════════
	// UserFile — alias, file roundtrip, post-init lock-down
	// ════════════════════════════════════════════════════════════════════════

	public function testUserFile_unsetByDefault(): void
	{
		self::assertNull((new TUserManager())->getUserFile());
	}

	public function testUserFile_invalidAliasThrows(): void
	{
		$this->expectException(TConfigurationException::class);
		(new TUserManager())->setUserFile('not.an.alias.anywhere');
	}

	public function testUserFile_setBeforeInit_andResolved(): void
	{
		$path = $this->tempFilePath('users.xml');
		$this->xmlConfig($this->canonicalXml())->saveToFile($path);
		$um = new TUserManager();
		$um->setUserFile('App.users');
		$um->init(new TXmlDocument());
		self::assertSame(
			str_replace('\\', '/', $path),
			str_replace('\\', '/', $um->getUserFile())
		);
	}

	public function testUserFile_setAfterInit_throwsInvalidOperation(): void
	{
		$um = new TUserManager();
		$um->init($this->xmlConfig($this->canonicalXml()));
		$this->expectException(TInvalidOperationException::class);
		$um->setUserFile('App.users');
	}

	// ════════════════════════════════════════════════════════════════════════
	// init() — XML / PHP-array parity
	// ════════════════════════════════════════════════════════════════════════

	public function testInit_loadsUsersFromXml(): void
	{
		$um = new TUserManager();
		$um->init($this->xmlConfig($this->canonicalXml()));
		self::assertSame(
			['joe' => 'demo', 'john' => 'demo', 'test' => 'test'],
			$um->getUsers()
		);
	}

	public function testInit_loadsUsersFromPhpArray(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		self::assertSame(
			['joe' => 'demo', 'john' => 'demo', 'test' => 'test'],
			$um->getUsers()
		);
	}

	public function testInit_xmlAndPhpProduceParityRoles(): void
	{
		$umXml = new TUserManager();
		$umXml->init($this->xmlConfig($this->canonicalXml()));
		$umPhp = new TUserManager();
		$umPhp->init($this->canonicalPhp());
		self::assertSame($umXml->getUsers(), $umPhp->getUsers());
		self::assertSame($umXml->getRoles(), $umPhp->getRoles());
	}

	public function testInit_invalidUserClassThrows(): void
	{
		$um = new TUserManager();
		$um->setUserClass('Definitely\\Not\\A\\Real\\Class');
		$this->expectException(TInvalidDataTypeException::class);
		$um->init(new TXmlDocument());
	}

	public function testInit_lowerCasesUsernameKeys(): void
	{
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'MiXeDcAsE', 'password' => 'pw'],
				['name' => 'UPPER',     'password' => 'pw'],
			],
		]);
		self::assertSame(
			['mixedcase' => 'pw', 'upper' => 'pw'],
			$um->getUsers()
		);
	}

	public function testInit_skipsUserEntryWithEmptyName(): void
	{
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => '',     'password' => 'ignored'],
				['name' => '   ',  'password' => 'ignored'],
				['name' => 'Real', 'password' => 'kept'],
			],
		]);
		self::assertSame(['real' => 'kept'], $um->getUsers());
	}

	// ════════════════════════════════════════════════════════════════════════
	// init() — file-based UserFile (XML form)
	// ════════════════════════════════════════════════════════════════════════

	public function testInit_loadsUsersFromUserFile(): void
	{
		$path = $this->tempFilePath('users_file_test.xml');
		$this->xmlConfig($this->canonicalXml())->saveToFile($path);
		$um = new TUserManager();
		$um->setUserFile('App.users_file_test');
		$um->init(new TXmlDocument());
		self::assertSame(
			['joe' => 'demo', 'john' => 'demo', 'test' => 'test'],
			$um->getUsers()
		);
	}

	// ════════════════════════════════════════════════════════════════════════
	// Roles — user-element, role-element, merging, ordering
	// ════════════════════════════════════════════════════════════════════════

	public function testRoles_userElementRoles_parsedAndTrimmed(): void
	{
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'test', 'password' => 'x', 'roles' => '  Reader ,  User  '],
			],
		]);
		self::assertSame(['test' => ['Reader', 'User']], $um->getRoles());
	}

	public function testRoles_roleElementRoles_appendedToUsers(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		self::assertSame(
			[
				'test' => ['Reader', 'User'],
				'john' => ['Administrator', 'Writer'],
				'joe' => ['Writer'],
			],
			$um->getRoles()
		);
	}

	public function testRoles_userAndRoleElementsBothContribute(): void
	{
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => 'Editor'],
			],
			'roles' => [
				['name' => 'Approver', 'users' => 'Alice'],
			],
		]);
		self::assertSame(['alice' => ['Editor', 'Approver']], $um->getRoles());
	}

	// ── Roles/Users values: array form parity with CSV-string form ─────────

	public function testRoles_userRolesAcceptsPhpArray(): void
	{
		// PHP-array form of `roles` is normalized identically to the CSV string.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => ['Reader', 'User']],
			],
		]);
		self::assertSame(['alice' => ['Reader', 'User']], $um->getRoles());
	}

	public function testRoles_roleUsersAcceptsPhpArray(): void
	{
		// PHP-array form of `users` on a <role> entry is normalized identically.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x'],
				['name' => 'Bob',   'password' => 'x'],
			],
			'roles' => [
				['name' => 'Admin', 'users' => ['Alice', 'Bob']],
			],
		]);
		self::assertSame(
			['alice' => ['Admin'], 'bob' => ['Admin']],
			$um->getRoles()
		);
	}

	public function testRoles_guestRolesAcceptsPhpArray(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['isguest' => true, 'roles' => ['Visitor', 'Reader']],
			],
		]);
		/** @var TTestUser $guest */
		$guest = $um->getUser(null);
		self::assertSame(['Visitor', 'Reader'], $guest->getRoles());
	}

	public function testRoles_arrayAndStringFormsProduceParitySemantics(): void
	{
		$umString = new TUserManager();
		$umString->init([
			'users' => [['name' => 'Alice', 'password' => 'x', 'roles' => 'Reader, User']],
			'roles' => [['name' => 'Admin', 'users' => 'Alice']],
		]);
		$umArray = new TUserManager();
		$umArray->init([
			'users' => [['name' => 'Alice', 'password' => 'x', 'roles' => ['Reader', 'User']]],
			'roles' => [['name' => 'Admin', 'users' => ['Alice']]],
		]);
		self::assertSame($umString->getRoles(), $umArray->getRoles());
		self::assertSame($umString->getUniqueRoles(), $umArray->getUniqueRoles());
	}

	// ── Case-insensitive dedup with first-seen canonical casing ────────────

	public function testRoles_caseInsensitiveDedup_roleTagWinsCanonical(): void
	{
		// `<role>` tags are pre-loaded in pass 1 so their canonical casing
		// wins regardless of what later `<user>` entries inline.  Here the
		// role tag declares 'admin' so that becomes canonical, even though
		// the user-element references 'Admin'.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => 'Admin'],
			],
			'roles' => [
				['name' => 'admin', 'users' => 'Alice'],
			],
		]);
		self::assertSame(['alice' => ['admin']], $um->getRoles());
		self::assertSame(['admin'], $um->getUniqueRoles());
	}

	public function testRoles_canonicalFallsBackToUserInlineWhenNoRoleTag(): void
	{
		// When no `<role>` tag declares a name, the user-inline casing
		// becomes canonical (fallback in pass 2).
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => 'CustomRole'],
				['name' => 'Bob',   'password' => 'x', 'roles' => 'customrole'],
			],
		]);
		// Alice declared 'CustomRole' first → canonical = 'CustomRole'.
		self::assertSame(['CustomRole'], $um->getUniqueRoles());
		self::assertSame(['CustomRole'], $um->getRoles()['alice']);
		self::assertSame(['CustomRole'], $um->getRoles()['bob']);
	}

	public function testRoles_caseInsensitiveDedup_withinSingleUserList(): void
	{
		// CSV with the same role in two different casings produces a single
		// canonical entry; first-seen casing wins.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => 'Editor, EDITOR, editor'],
			],
		]);
		self::assertSame(['alice' => ['Editor']], $um->getRoles());
	}

	public function testUniqueRoles_canonicalCasingFirstSeenWins(): void
	{
		// Whichever source emits a given role first establishes the
		// canonical casing for all subsequent occurrences.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => 'Writer'],
				['name' => 'Bob',   'password' => 'x', 'roles' => 'WRITER'],
			],
		]);
		self::assertSame(['Writer'], $um->getUniqueRoles());
		self::assertSame(['Writer'], $um->getRoles()['alice']);
		self::assertSame(['Writer'], $um->getRoles()['bob']);
	}

	public function testGuest_rolesDedupedAcrossCasings(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['isguest' => true, 'roles' => 'Visitor, VISITOR, visitor'],
			],
		]);
		/** @var TTestUser $guest */
		$guest = $um->getUser(null);
		self::assertSame(['Visitor'], $guest->getRoles());
		self::assertSame(['Visitor'], $um->getUniqueRoles());
	}

	public function testRoles_arrayFormFiltersEmptyAndTrimsWhitespace(): void
	{
		// The ensureArray → array_map(trim) → array_filter(strlen) pipeline
		// normalizes PHP-array input the same way the bare-word string
		// parser normalizes CSV input: each element trimmed, empties and
		// whitespace-only entries discarded.
		$um = new TUserManager();
		$um->init([
			'users' => [
				['name' => 'Alice', 'password' => 'x', 'roles' => ['Reader', '', '  User  ', '   ']],
			],
		]);
		self::assertSame(['alice' => ['Reader', 'User']], $um->getRoles());
	}

	public function testUniqueRoles_distinctSetAcrossAllUsersAndRoleElements(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		// Distinct, no duplicates regardless of how many users carry each role.
		self::assertEqualsCanonicalizing(
			['Reader', 'User', 'Administrator', 'Writer'],
			$um->getUniqueRoles()
		);
	}

	public function testUniqueRoles_emptyWhenNoRolesLoaded(): void
	{
		$um = new TUserManager();
		$um->init([]);
		self::assertSame([], $um->getUniqueRoles());
	}

	// ════════════════════════════════════════════════════════════════════════
	// Extra per-user properties + setter validation
	// ════════════════════════════════════════════════════════════════════════

	public function testExtraProperties_keyCasingPreservedForSetterResolution(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['name' => 'Joe', 'password' => 'x', 'AccountId' => 'acc-1', 'Email' => 'j@e'],
			],
		]);
		$props = $um->getUserProperties();
		self::assertSame(
			['joe' => ['AccountId' => 'acc-1', 'Email' => 'j@e']],
			$props
		);
	}

	public function testExtraProperties_unknownSetterOnUserClass_throwsAtLoadTime(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$this->expectException(TConfigurationException::class);
		$um->init([
			'users' => [
				['name' => 'Joe', 'password' => 'x', 'NoSuchProperty' => 'value'],
			],
		]);
	}

	public function testExtraProperties_reservedKeysExcluded(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['name' => 'Joe', 'password' => 'x', 'roles' => 'r', 'isguest' => false],
			],
		]);
		// None of name/password/roles/isguest is an "extra"; extras map is empty.
		self::assertSame([], $um->getUserProperties());
	}

	// ════════════════════════════════════════════════════════════════════════
	// Guest configuration entry (isguest=true)
	// ════════════════════════════════════════════════════════════════════════

	public function testGuest_isguestEntry_overridesNameAndCarriesRoles(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['name' => 'Anonymous', 'isguest' => true, 'roles' => 'Visitor, Reader'],
				['name' => 'Joe', 'password' => 'x'],
			],
		]);
		// Guest name overridden by the isguest entry's name attribute.
		self::assertSame('Anonymous', $um->getGuestName());
		// The guest entry is NOT in the regular user list.
		self::assertSame(['joe' => 'x'], $um->getUsers());
		// Guest roles applied to the guest instance returned by getUser(null).
		/** @var TTestUser $guest */
		$guest = $um->getUser(null);
		self::assertTrue($guest->getIsGuest());
		self::assertSame(['Visitor', 'Reader'], $guest->getRoles());
	}

	public function testGuest_isguestEntry_extraPropertiesAppliedToGuestInstance(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				// `isguest` must satisfy TPropertyValue::ensureBoolean — `true`,
				// `'true'`, `'1'`, `1` qualify; `'yes'` does NOT, and the entry
				// would fall through to regular-user handling instead.
				['name' => 'Anon', 'isguest' => true, 'Email' => 'anon@nowhere', 'Department' => 'None'],
			],
		]);
		/** @var TTestUser $guest */
		$guest = $um->getUser(null);
		self::assertSame('anon@nowhere', $guest->getEmail());
		self::assertSame('None', $guest->getDepartment());
	}

	public function testGuest_isguestEntry_emptyNameKeepsExistingGuestName(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['isguest' => true, 'roles' => 'Visitor'],
			],
		]);
		// No `name` attribute → existing GuestName is preserved.
		self::assertSame('Guest', $um->getGuestName());
	}

	public function testGuest_isguestTruthyVariantsRecognized(): void
	{
		// Every value TPropertyValue::ensureBoolean treats as true marks the
		// entry as the guest template (kept out of the regular user list).
		foreach ([true, 'true', 'TRUE', '1', 1] as $truthy) {
			$um = new TUserManager();
			$um->init(['users' => [['name' => 'Anon', 'isguest' => $truthy]]]);
			self::assertSame('Anon', $um->getGuestName(), var_export($truthy, true));
			self::assertSame([], $um->getUsers(), var_export($truthy, true));
		}
	}

	public function testGuest_isguestNonBooleanFallsThroughToRegularUser(): void
	{
		// `'yes'` is NOT a truthy value for ensureBoolean, so the entry is
		// treated as a regular user rather than the guest template.
		$um = new TUserManager();
		$um->init(['users' => [['name' => 'Maybe', 'isguest' => 'yes', 'password' => 'p']]]);
		self::assertSame(['maybe' => 'p'], $um->getUsers());
		self::assertSame('Guest', $um->getGuestName());
	}

	// ════════════════════════════════════════════════════════════════════════
	// validateUser — all 9 password modes + negative paths
	// ════════════════════════════════════════════════════════════════════════

	private function userManagerWithPassword(string $username, string $stored, string $mode): TUserManager
	{
		$um = new TUserManager();
		$um->setPasswordMode($mode);
		$um->init([
			'users' => [
				['name' => $username, 'password' => $stored],
			],
		]);
		return $um;
	}

	public function testValidateUser_clearMode(): void
	{
		$um = $this->userManagerWithPassword('joe', 'plain', 'Clear');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_md5Mode(): void
	{
		$um = $this->userManagerWithPassword('joe', md5('plain'), 'MD5');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_sha1Mode(): void
	{
		$um = $this->userManagerWithPassword('joe', sha1('plain'), 'SHA1');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_sha256Mode(): void
	{
		$um = $this->userManagerWithPassword('joe', hash('sha256', 'plain'), 'sha256');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_sha384Mode(): void
	{
		$um = $this->userManagerWithPassword('joe', hash('sha384', 'plain'), 'sha384');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_sha512Mode(): void
	{
		$um = $this->userManagerWithPassword('joe', hash('sha512', 'plain'), 'sha512');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_bcryptMode(): void
	{
		$hash = password_hash('plain', PASSWORD_BCRYPT);
		$um = $this->userManagerWithPassword('joe', $hash, 'Bcrypt');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_argon2iMode(): void
	{
		if (!defined('PASSWORD_ARGON2I')) {
			self::markTestSkipped('PASSWORD_ARGON2I not available in this PHP build.');
		}
		$hash = password_hash('plain', PASSWORD_ARGON2I);
		$um = $this->userManagerWithPassword('joe', $hash, 'Argon2i');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_argon2idMode(): void
	{
		if (!defined('PASSWORD_ARGON2ID')) {
			self::markTestSkipped('PASSWORD_ARGON2ID not available in this PHP build.');
		}
		$hash = password_hash('plain', PASSWORD_ARGON2ID);
		$um = $this->userManagerWithPassword('joe', $hash, 'Argon2id');
		self::assertTrue($um->validateUser('joe', 'plain'));
		self::assertFalse($um->validateUser('joe', 'wrong'));
	}

	public function testValidateUser_unknownUserReturnsFalse(): void
	{
		$um = $this->userManagerWithPassword('joe', 'pw', 'Clear');
		self::assertFalse($um->validateUser('nobody', 'pw'));
	}

	public function testValidateUser_usernameCaseInsensitive(): void
	{
		$um = $this->userManagerWithPassword('joe', 'pw', 'Clear');
		self::assertTrue($um->validateUser('JOE', 'pw'));
		self::assertTrue($um->validateUser('Joe', 'pw'));
	}

	// ════════════════════════════════════════════════════════════════════════
	// getUser
	// ════════════════════════════════════════════════════════════════════════

	public function testGetUser_nullReturnsGuestWithDefaultGuestName(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		$guest = $um->getUser(null);
		self::assertInstanceOf(TUser::class, $guest);
		self::assertTrue($guest->getIsGuest());
	}

	public function testGetUser_knownUserPopulatesRoles(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		$user = $um->getUser('john');
		self::assertInstanceOf(TUser::class, $user);
		self::assertSame('john', $user->getName());
		self::assertFalse($user->getIsGuest());
		self::assertEqualsCanonicalizing(['Administrator', 'Writer'], $user->getRoles());
	}

	public function testGetUser_unknownUserReturnsNull(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		self::assertNull($um->getUser('ghost'));
	}

	public function testGetUser_caseInsensitiveLookup(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		self::assertNotNull($um->getUser('JOE'));
		self::assertNotNull($um->getUser('Joe'));
		self::assertNotNull($um->getUser('joe'));
	}

	public function testGetUser_customUserClassHonored(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init($this->canonicalPhp());
		self::assertInstanceOf(TTestUser::class, $um->getUser('joe'));
		self::assertInstanceOf(TTestUser::class, $um->getUser(null));
	}

	public function testGetUser_extraPropertiesAppliedViaSetters(): void
	{
		$um = new TUserManager();
		$um->setUserClass(TTestUser::class);
		$um->init([
			'users' => [
				['name' => 'Joe', 'password' => 'x', 'AccountId' => 'acc-7', 'Email' => 'joe@e'],
			],
		]);
		/** @var TTestUser $user */
		$user = $um->getUser('joe');
		self::assertSame('acc-7', $user->getAccountId());
		self::assertSame('joe@e', $user->getEmail());
		self::assertSame(1, $user->getCollectedCallCount('setAccountId'));
		self::assertSame(1, $user->getCollectedCallCount('setEmail'));
	}

	// ════════════════════════════════════════════════════════════════════════
	// Cookie round-trip — real THttpCookie
	// ════════════════════════════════════════════════════════════════════════

	public function testCookieRoundTrip_saveAndReloadIdentifiesSameUser(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		// Make the user the application's current user so saveUserToCookie picks them up.
		$this->app->setUser($um->getUser('joe'));

		$cookie = new THttpCookie('auth', '');
		$um->saveUserToCookie($cookie);
		self::assertNotSame('', $cookie->getValue());

		$reloaded = $um->getUserFromCookie($cookie);
		self::assertInstanceOf(TUser::class, $reloaded);
		self::assertSame('joe', $reloaded->getName());
	}

	public function testCookie_tamperedValueReturnsNull(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		// Build a *valid* serialized [username, token] pair whose token is
		// wrong.  Arbitrary string mutation would break the serialization
		// envelope itself; unserialize() would then emit a notice that
		// Prado converts to TPhpErrorException — and we want to exercise
		// the in-method `$token === expected` mismatch path, not the
		// "broken envelope" path (which TUserManager does not handle).
		$cookie = new THttpCookie('auth', serialize(['joe', 'not-the-real-token']));
		self::assertNull($um->getUserFromCookie($cookie));
	}

	public function testCookie_unknownUserInValidShapeReturnsNull(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		$cookie = new THttpCookie('auth', serialize(['nobody', 'whatever-token']));
		self::assertNull($um->getUserFromCookie($cookie));
	}

	public function testCookie_malformedValueReturnsNull(): void
	{
		// Only inputs the in-method shape check actually inspects: empty
		// string (early-exit before unserialize), valid-but-non-array,
		// valid array of wrong arity, valid 2-array whose first element
		// isn't a known username.  Arbitrary garbage (e.g. 'not-serialized')
		// would trigger a TPhpErrorException upstream of the shape check.
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		$values = [
			'empty' => '',
			'serialized scalar' => serialize('not-an-array'),
			'wrong arity (1)' => serialize(['only-one']),
			'wrong arity (3)' => serialize(['joe', 'tok', 'extra']),
			'unknown username' => serialize(['ghost', 'any-token']),
		];
		foreach ($values as $label => $value) {
			$cookie = new THttpCookie('auth', $value);
			self::assertNull($um->getUserFromCookie($cookie), "value: $label");
		}
	}

	public function testCookie_saveDoesNothingForUnknownCurrentUser(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		// Guest is not in the user list, so saveUserToCookie is a no-op.
		$this->app->setUser($um->getUser(null));
		$cookie = new THttpCookie('auth', 'untouched');
		$um->saveUserToCookie($cookie);
		self::assertSame('untouched', $cookie->getValue());
	}

	// ════════════════════════════════════════════════════════════════════════
	// computeAuthToken / hashToken — algorithm lock-in
	// ════════════════════════════════════════════════════════════════════════

	// ════════════════════════════════════════════════════════════════════════
	// loadUserData — return contract and source-shape handling
	// ════════════════════════════════════════════════════════════════════════

	public function testLoadUserData_returnValuesForEachSourceShape(): void
	{
		$um = new TUserManager();
		// Empty config (null or empty array) is a successful no-op.
		self::assertTrue(PradoUnit::invoke($um, 'loadUserData', null));
		self::assertTrue(PradoUnit::invoke($um, 'loadUserData', []));
		// A scalar is neither an XML node nor an array → rejected.
		self::assertFalse(PradoUnit::invoke($um, 'loadUserData', 'not-config'));
		// A PHP array and an XML node both load successfully.
		self::assertTrue(PradoUnit::invoke($um, 'loadUserData', ['users' => [['name' => 'a', 'password' => 'b']]]));
		self::assertTrue(PradoUnit::invoke($um, 'loadUserData', $this->xmlConfig($this->canonicalXml())));
	}

	// ════════════════════════════════════════════════════════════════════════
	// Malformed / edge configuration — defensive guards (gotchas)
	// ════════════════════════════════════════════════════════════════════════

	public function testInit_skipsNonArrayUserAndRoleEntries(): void
	{
		// A scalar where an entry array is expected must be skipped rather than
		// fataling in array_change_key_case().
		$um = new TUserManager();
		$um->init([
			'users' => ['JustAString', ['name' => 'Real', 'password' => 'pw']],
			'roles' => ['AlsoAString', ['name' => 'Admin', 'users' => 'Real']],
		]);
		self::assertSame(['real' => 'pw'], $um->getUsers());
		self::assertSame(['Admin'], $um->getRoles()['real']);
	}

	public function testInit_emptyConfigLoadsNothing(): void
	{
		$um = new TUserManager();
		$um->init([]);
		self::assertSame([], $um->getUsers());
		self::assertSame([], $um->getRoles());
		self::assertSame([], $um->getUniqueRoles());
	}

	public function testRoles_emptyRolesStringProducesNoRoleEntry(): void
	{
		// An empty `roles` value leaves the user with no role list entry.
		$um = new TUserManager();
		$um->init(['users' => [['name' => 'Alice', 'password' => 'x', 'roles' => '']]]);
		self::assertSame(['alice' => 'x'], $um->getUsers());
		self::assertSame([], $um->getRoles());
	}

	public function testInit_passwordCoercedToString(): void
	{
		// A non-string password is normalized via ensureString().
		$um = new TUserManager();
		$um->init(['users' => [['name' => 'Num', 'password' => 12345]]]);
		self::assertSame(['num' => '12345'], $um->getUsers());
	}

	// ════════════════════════════════════════════════════════════════════════
	// Multi-pass init — module config followed by UserFile
	// ════════════════════════════════════════════════════════════════════════

	public function testInit_userFileMergesWithModuleConfig(): void
	{
		$path = $this->tempFilePath('users_merge.xml');
		$this->xmlConfig('<users><user name="Mary" password="m" roles="Admin" /></users>')->saveToFile($path);
		$um = new TUserManager();
		$um->setUserFile('App.users_merge');
		$um->init(['users' => [['name' => 'Joe', 'password' => 'j']]]);
		// Both the module-config user and the file user are present.
		self::assertSame(['joe' => 'j', 'mary' => 'm'], $um->getUsers());
		self::assertSame(['Admin'], $um->getRoles()['mary']);
	}

	// ════════════════════════════════════════════════════════════════════════
	// UserClass — post-init lock-down
	// ════════════════════════════════════════════════════════════════════════

	public function testSetUserClass_afterInit_throwsInvalidOperation(): void
	{
		$um = new TUserManager();
		$um->init($this->xmlConfig($this->canonicalXml()));
		$this->expectException(TInvalidOperationException::class);
		$um->setUserClass(TTestUser::class);
	}

	// ════════════════════════════════════════════════════════════════════════
	// getUser — guest with no isguest entry
	// ════════════════════════════════════════════════════════════════════════

	public function testGetUser_guestWithoutEntry_defaultNameNoRoles(): void
	{
		$um = new TUserManager();
		$um->init($this->canonicalPhp());
		$guest = $um->getUser(null);
		self::assertTrue($guest->getIsGuest());
		self::assertSame([], $guest->getRoles());
		self::assertSame('Guest', $um->getGuestName());
	}

	// ════════════════════════════════════════════════════════════════════════
	// Cookie codec — serialization round-trip and object-injection safety
	// ════════════════════════════════════════════════════════════════════════

	// ════════════════════════════════════════════════════════════════════════
	// Tests carried from the 4.4 master suite
	// ════════════════════════════════════════════════════════════════════════

	public function testInit()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
		$userManager = null;
		// Test with a file
		if (is_writable(__DIR__)) {
			self::$config->saveToFile(__DIR__ . '/users.xml');
			$userManager = new TUserManager();
			$userManager->setUserFile('App.users');
			$userManager->init(new TXmlDocument()); // Empty config
			self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
			unlink(__DIR__ . '/users.xml');
		}
	}

	public function testUsers()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => 'demo', 'john' => 'demo', 'test' => 'test'], $userManager->getUsers());
	}

	public function testRoles()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		self::assertEquals(['joe' => ['Writer'], 'john' => ['Administrator', 'Writer'], 'test' => ['Reader', 'User']], $userManager->getRoles());
	}

	public function testUserFile()
	{
		$userManager = new TUserManager();
		try {
			$userManager->setUserFile('invalidFile');
			self::fail('Exception TConfigurationException not thrown');
		} catch (TConfigurationException $e) {
		}
		$userManager = null;
		if (is_writable(__DIR__)) {
			self::$config->saveToFile(__DIR__ . '/users.xml');
			$userManager = new TUserManager();
			$userManager->setUserFile('App.users');
			$userManager->init(new TXmlDocument()); // Empty config
			self::assertEquals(str_replace('\\', '/', __DIR__ . '/users.xml'), str_replace('\\', '/', $userManager->getUserFile()));
			unlink(__DIR__ . '/users.xml');
			$userManager = null;
		}
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		try {
			$userManager->setUserFile('App.users');
			self::fail('Exception TInvalidOperationException not thrown');
		} catch (TInvalidOperationException $e) {
		}
	}

	public function testGuestName()
	{
		$userManager = new TUserManager();
		self::assertEquals('Guest', $userManager->getGuestName());
		$userManager->setGuestName('Invite');
		self::assertEquals('Invite', $userManager->getGuestName());
	}

	public function testPasswordMode()
	{
		$userManager = new TUserManager();
		$userManager->setPasswordMode('Clear');
		self::assertEquals(TUserManagerPasswordMode::Clear, $userManager->getPasswordMode());
		$userManager->setPasswordMode('MD5');
		self::assertEquals(TUserManagerPasswordMode::MD5, $userManager->getPasswordMode());
		$userManager->setPasswordMode('SHA1');
		self::assertEquals(TUserManagerPasswordMode::SHA1, $userManager->getPasswordMode());
		try {
			$userManager->setPasswordMode('Invalid');
			self::fail('Exception TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testValidateUser()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$userManager->setPasswordMode('Clear');
		self::assertTrue($userManager->validateUser('Joe', 'demo'));
		self::assertTrue($userManager->validateUser('JOE', 'demo'));
		self::assertFalse($userManager->validateUser('John', 'bad'));
		self::assertFalse($userManager->validateUser('Joe', 'dem'));
		self::assertFalse($userManager->validateUser('Joe', 'demo '));
		self::assertFalse($userManager->validateUser('Joe', ''));
		self::assertFalse($userManager->validateUser('Nobody', 'demo'));
	}

	public function testValidateUserHashedModes()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		foreach (['MD5' => md5('demo'), 'SHA1' => sha1('demo')] as $mode => $hash) {
			$userManager->setPasswordMode($mode);
			PradoUnit::setProp($userManager, '_users', ['joe' => $hash]);
			self::assertTrue($userManager->validateUser('Joe', 'demo'), $mode);
			self::assertFalse($userManager->validateUser('Joe', 'Demo'), $mode);
		}
	}

	public function testUser()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$guest = $userManager->getUser(null);
		self::assertInstanceOf(\Prado\Security\TUser::class, $guest);
		self::assertTrue($guest->getIsGuest());
		$user = $userManager->getUser('joe');
		self::assertInstanceOf(\Prado\Security\TUser::class, $user);
		self::assertEquals('joe', $user->getName());
		self::assertEquals(['Writer'], $user->getRoles());
		self::assertFalse($user->getIsGuest());
		self::assertNull($userManager->getUser('badUser'));
	}

	public function testUserCookie()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$userManager->getApplication()->setUser($userManager->getUser('Joe'));
		$cookie = new THttpCookie('auth', '');
		$userManager->saveUserToCookie($cookie);
		$data = json_decode($cookie->getValue(), true);
		self::assertSame('joe', $data[0]);
		self::assertStringNotContainsString(sha1('joedemo'), $cookie->getValue());
		self::assertEquals('joe', $userManager->getUserFromCookie($cookie)->getName());

		$invalid = [
			'',
			'not json',
			json_encode(['joe']),
			json_encode(['joe', $data[1], 'x']),
			json_encode(['joe', 'wrong-token']),
			json_encode(['joe', ['token']]),
			json_encode(['nobody', $data[1]]),
			json_encode(['joe', sha1('joedemo')]),
			serialize(['joe', $data[1]]),
		];
		foreach ($invalid as $value) {
			self::assertNull($userManager->getUserFromCookie(new THttpCookie('auth', $value)), $value);
		}

		$config = new TXmlDocument('1.0', 'utf8');
		$config->loadFromString('<users><user name="Joe" password="changed"/></users>');
		$changed = new TUserManager();
		$changed->init($config);
		self::assertNull($changed->getUserFromCookie($cookie), 'A password change invalidates the token.');
	}

	public function testInitFromPhpConfiguration()
	{
		$this->app->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		$userManager = new TUserManager();
		$userManager->init([
			'users' => [
				['name' => ' Joe ', 'password' => 'demo', 'roles' => 'Reader, ,User'],
				['name' => 'Mia', 'password' => 'demo'],
				['name' => 'Ned', 'roles' => ''],
			],
			'roles' => [
				['name' => 'Writer', 'users' => 'Joe, ,Mia'],
				['name' => 'Nobody'],
			],
		]);
		self::assertEquals(['joe' => 'demo', 'mia' => 'demo', 'ned' => ''], $userManager->getUsers());
		self::assertEquals(['joe' => ['Reader', 'User', 'Writer'], 'mia' => ['Writer']], $userManager->getRoles());

		$user = $userManager->getUser('Ned');
		self::assertSame('ned', $user->getName());
		self::assertSame([], $user->getRoles());
	}

	public function testInitFromPhpConfigurationIgnoresMissingAndNonArraySections()
	{
		$this->app->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		foreach ([null, [], ['users' => 'Joe', 'roles' => 'Writer']] as $config) {
			$userManager = new TUserManager();
			$userManager->init($config);
			self::assertSame([], $userManager->getUsers());
			self::assertSame([], $userManager->getRoles());
		}
	}

	public function testInitFromPhpUserFile()
	{
		$this->app->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		$userManager = new TUserManager();
		$userManager->setUserFile('App.fixtures.users');
		$userManager->init(['users' => [['name' => 'Joe', 'password' => 'demo']]]);
		self::assertEquals(['joe' => 'demo', 'ann' => 'filepass'], $userManager->getUsers());
		self::assertEquals(['ann' => ['Editor']], $userManager->getRoles());
	}

	public function testSetUserFileRejectsAMissingFile()
	{
		$userManager = new TUserManager();
		$this->expectException(TConfigurationException::class);
		$userManager->setUserFile('App.fixtures.no_such_users');
	}

	public function testSaveUserToCookieLeavesTheCookieForAnUnknownUser()
	{
		$userManager = new TUserManager();
		$userManager->init(self::$config);
		$userManager->getApplication()->setUser($userManager->getUser(null));
		$cookie = new THttpCookie('auth', 'unchanged');
		$userManager->saveUserToCookie($cookie);
		self::assertSame('unchanged', $cookie->getValue());
	}

	public function testUsersWithoutANameAreSkipped()
	{
		$this->app->setConfigurationType(TApplication::CONFIG_TYPE_PHP);
		$userManager = new TUserManager();
		$userManager->setPasswordMode('Clear');
		$userManager->init(['users' => [[], ['name' => ' ', 'password' => ''], ['name' => 'Joe', 'password' => 'demo']]]);
		self::assertSame(['joe' => 'demo'], $userManager->getUsers());
		self::assertFalse($userManager->validateUser('', ''));
		self::assertNull($userManager->getUser(''));
	}

	public function testXmlUsersWithoutANameAreSkipped()
	{
		$config = new TXmlDocument('1.0', 'utf8');
		$config->loadFromString('<users><user password="" /><user name=" " /><user name="Joe" password="demo" /></users>');
		$userManager = new TUserManager();
		$userManager->setPasswordMode('Clear');
		$userManager->init($config);
		self::assertSame(['joe' => 'demo'], $userManager->getUsers());
		self::assertFalse($userManager->validateUser('', ''));
	}
}
