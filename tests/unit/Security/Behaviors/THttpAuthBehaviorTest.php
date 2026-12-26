<?php

namespace Prado\Test\Unit\Security\Behaviors;

use Prado\Test\Unit\Harness\Security\TTestUser;
use Prado\Test\Unit\PradoUnit;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Caching\ICache;
use Prado\Exceptions\TConfigurationException;
use Prado\Security\Behaviors\IBearerTokenStore;
use Prado\Security\Behaviors\THttpAuthBehavior;
use Prado\Security\IUser;
use Prado\Security\TAuthManager;
use Prado\Security\TUserManager;
use Prado\TModule;
use Prado\Web\THttpResponse;
use Prado\Xml\TXmlDocument;

/**
 * Test subclass exposing a fake `$_SERVER` environment via the
 * {@see THttpAuthBehavior::getServerVariable()} seam.
 */
class TTestHttpAuthBehavior extends THttpAuthBehavior
{
	/** @var array<string, string> fake server variables */
	public array $serverVars = [];

	protected function getServerVariable(string $name, ?string $default = null): ?string
	{
		return $this->serverVars[$name] ?? $default;
	}
}

/**
 * Response subclass that records appended headers instead of emitting them,
 * since `header()` cannot run in the CLI test runner.
 */
class TTestHttpAuthResponse extends THttpResponse
{
	/** @var array<int, array{0: string, 1: bool}> recorded [header, replace] pairs */
	public array $headers = [];

	public function appendHeader($header, bool $replace = true, int $response_code = 0): void
	{
		$this->headers[] = [$header, $replace];
	}
}

/**
 * In-memory ICache module for Digest nonce storage in tests.
 */
class TTestNonceCache extends TModule implements ICache
{
	/** @var array<string, mixed> */
	public array $data = [];

	public function get($id)
	{
		return $this->data[$id] ?? false;
	}

	public function set($id, $value, $expire = 0, $dependency = null)
	{
		$this->data[$id] = $value;
		return true;
	}

	public function add($id, $value, $expire = 0, $dependency = null)
	{
		if (isset($this->data[$id])) {
			return false;
		}
		return $this->set($id, $value, $expire, $dependency);
	}

	public function delete($id)
	{
		unset($this->data[$id]);
		return true;
	}

	public function flush()
	{
		$this->data = [];
		return true;
	}

	public static function getIsAvailable(): bool
	{
		return true;
	}
}

/**
 * Token store module resolving one fixed token to a named user.
 */
class TTestBearerTokenStore extends TModule implements IBearerTokenStore
{
	public string $validToken = 'good-token';
	public string $username = 'Joe';

	public function resolveToken(#[\SensitiveParameter] string $token): ?IUser
	{
		if ($token !== $this->validToken) {
			return null;
		}
		$users = $this->getApplication()->getModule('users');
		return $users->getUser($this->username);
	}
}

class THttpAuthBehaviorTest extends \PHPUnit\Framework\TestCase
{
	public static TTestApplication $app;
	public static TUserManager $usrMgr;

	private TTestHttpAuthResponse $response;

	public static function setUpBeforeClass(): void
	{
		self::$app = new TTestApplication();

		self::$usrMgr = new TUserManager();
		// PasswordMode is a module property, not part of the content config;
		// it must be set on the instance before init().
		self::$usrMgr->setPasswordMode('Clear');
		$config = new TXmlDocument('1.0', 'utf8');
		$config->loadFromString('<users><user name="Joe" password="demo"/><user name="John" password="demo" /><role name="Writer" users="Joe,John" /></users>');
		self::$usrMgr->init($config);
		self::$app->setModule('users', self::$usrMgr);

		$cache = new TTestNonceCache();
		$cache->init(null);
		self::$app->setModule('ncache', $cache);

		$store = new TTestBearerTokenStore();
		$store->init(null);
		self::$app->setModule('tokens', $store);
	}

	public static function tearDownAfterClass(): void
	{
		self::$app->restoreApplication();
	}

	protected function setUp(): void
	{
		$this->response = new TTestHttpAuthResponse();
		self::$app->setResponse($this->response);
		self::$app->setUser(self::$usrMgr->getUser(null));
		PradoUnit::setProp(self::$app, '_requestCompleted', false);
		self::$app->getModule('ncache')->flush();
	}

	/**
	 * Creates an initialized TAuthManager with an attached test behavior.
	 * @param array<string, string> $serverVars fake server variables
	 * @param array<string, mixed> $props behavior property values, keyed by property name
	 * @return array{0: TAuthManager, 1: TTestHttpAuthBehavior}
	 */
	protected function makeAuth(array $serverVars = [], array $props = []): array
	{
		$auth = new TAuthManager();
		$auth->setUserManager('users');
		$auth->init(null);
		$behavior = new TTestHttpAuthBehavior();
		$behavior->serverVars = $serverVars;
		foreach ($props as $name => $value) {
			$behavior->{'set' . $name}($value);
		}
		$auth->attachBehavior('httpauth', $behavior);
		return [$auth, $behavior];
	}

	/** Builds a `Basic` Authorization header value. */
	protected function basicHeader(string $user, string $pass): string
	{
		return 'Basic ' . base64_encode($user . ':' . $pass);
	}

	/** Renders a Digest directive map as the header payload text. */
	protected function digestPayload(array $directives): string
	{
		$parts = [];
		foreach ($directives as $key => $value) {
			$parts[] = $key . '="' . $value . '"';
		}
		return implode(', ', $parts);
	}

	/**
	 * Computes an RFC 7616 qop=auth Digest directive set for the test fixture user.
	 * @param string $nonce
	 * @param string $algo
	 * @param string $password
	 * @param string $uri
	 * @param string $realm
	 * @return array<string, string> directives ready for {@see digestPayload()}
	 */
	protected function digestDirectives(string $nonce, string $algo = 'SHA-256', string $password = 'demo', string $uri = '/protected', string $realm = THttpAuthBehavior::DEFAULT_REALM): array
	{
		$hash = fn ($s) => strcasecmp($algo, 'MD5') === 0 ? md5($s) : hash('sha256', $s);
		$ha1 = $hash("Joe:$realm:$password");
		$ha2 = $hash("GET:$uri");
		$nc = '00000001';
		$cnonce = 'testcnonce';
		return [
			'username' => 'Joe',
			'realm' => $realm,
			'nonce' => $nonce,
			'uri' => $uri,
			'algorithm' => $algo,
			'qop' => 'auth',
			'nc' => $nc,
			'cnonce' => $cnonce,
			'response' => $hash("$ha1:$nonce:$nc:$cnonce:auth:$ha2"),
		];
	}

	// ---------------------------------------------------------------- accessors

	public function testDefaults()
	{
		$behavior = new THttpAuthBehavior();
		self::assertEquals([THttpAuthBehavior::SCHEME_BASIC], $behavior->getSchemes());
		self::assertEquals(THttpAuthBehavior::DEFAULT_REALM, $behavior->getRealm());
		self::assertEquals('', $behavior->getUserManagerID());
		self::assertEquals('', $behavior->getTokenStoreID());
		self::assertEquals('', $behavior->getCacheID());
		self::assertFalse($behavior->getRequireHttps());
		self::assertFalse($behavior->getAllowMd5Digest());
		self::assertEquals(300, $behavior->getNonceLifetime());
		self::assertTrue($behavior->getChallengeOnMissingCredentials());
		self::assertFalse($behavior->getStrictEvents());
		self::assertArrayHasKey('onAuthenticate', $behavior->events());
	}

	public function testSchemes()
	{
		$behavior = new THttpAuthBehavior();

		$behavior->setSchemes('basic, digest');
		self::assertEquals(['basic', 'digest'], $behavior->getSchemes());

		$behavior->setSchemes('ALL');
		self::assertEquals(['basic', 'digest', 'bearer'], $behavior->getSchemes());

		$behavior->setSchemes(['Bearer']);
		self::assertEquals(['bearer'], $behavior->getSchemes());

		$behavior->setSchemes('');
		self::assertEquals([], $behavior->getSchemes());

		// Empty elements, trailing comma, and mixed case are tolerated via
		// ARRAY_SKIP_EMPTY and the ensureArrayOfType pipeline.
		$behavior->setSchemes('Digest, , Basic,');
		self::assertEquals(['digest', 'basic'], $behavior->getSchemes());

		self::expectException(TConfigurationException::class);
		$behavior->setSchemes('negotiate');
	}

	public function testRealmSanitization()
	{
		$behavior = new THttpAuthBehavior();
		$behavior->setRealm('My App');
		self::assertEquals('My App', $behavior->getRealm());
		$behavior->setRealm('bad"realm\\injection');
		self::assertEquals('badrealminjection', $behavior->getRealm());
	}

	public function testNonceLifetimeClamp()
	{
		$behavior = new THttpAuthBehavior();
		$behavior->setNonceLifetime(60);
		self::assertEquals(60, $behavior->getNonceLifetime());
		$behavior->setNonceLifetime(0);
		self::assertEquals(1, $behavior->getNonceLifetime());
		$behavior->setNonceLifetime(-5);
		self::assertEquals(1, $behavior->getNonceLifetime());
	}

	// ---------------------------------------------------------------- dy- hooks

	public function testDyHandleUnauthorized()
	{
		[$auth, $behavior] = $this->makeAuth();

		// Pass-through before any challenge is sent.
		self::assertFalse($auth->dyHandleUnauthorized(false));
		self::assertTrue($auth->dyHandleUnauthorized(true));

		// A failed authentication sends the challenge and flips the flag.
		$behavior->serverVars = ['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'wrong')];
		$behavior->headerAuthenticate($auth, null);
		self::assertTrue($auth->dyHandleUnauthorized(false));
	}

	public function testDySkipSessionUpdate()
	{
		[$auth, $behavior] = $this->makeAuth();
		$joe = self::$usrMgr->getUser('Joe');
		$john = self::$usrMgr->getUser('John');

		// No HTTP-auth user this request: pass-through.
		self::assertFalse($auth->dySkipSessionUpdate(false, $joe));
		self::assertTrue($auth->dySkipSessionUpdate(true, $joe));

		// After HTTP auth, skip applies only to the exact authenticated instance.
		PradoUnit::setProp($behavior, '_httpAuthUser', $joe);
		self::assertTrue($auth->dySkipSessionUpdate(false, $joe));
		self::assertFalse($auth->dySkipSessionUpdate(false, $john));
	}

	// ---------------------------------------------------------------- headerAuthenticate

	public function testHeaderAuthenticateIgnoresNonAuthManagerSender()
	{
		$behavior = new TTestHttpAuthBehavior();
		$behavior->headerAuthenticate(new \stdClass(), null);
		self::assertNotEquals(401, $this->response->getStatusCode());
		self::assertEmpty($this->response->headers);
	}

	public function testHeaderAuthenticateSkipsAuthenticatedUser()
	{
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => $this->basicHeader('John', 'demo')]);
		self::$app->setUser(self::$usrMgr->getUser('Joe'));

		$behavior->headerAuthenticate($auth, null);

		// The session user stands; the header is never consulted.
		self::assertEquals('joe', self::$app->getUser()->getName());
		self::assertNotEquals(401, $this->response->getStatusCode());
	}

	public function testBasicSuccess()
	{
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'demo')]);

		$behavior->headerAuthenticate($auth, null);

		$user = self::$app->getUser();
		self::assertEquals('joe', $user->getName());
		self::assertFalse($user->getIsGuest());
		self::assertNotEquals(401, $this->response->getStatusCode());
		self::assertFalse(self::$app->getRequestCompleted());
		// The authenticated user suppresses the session write.
		self::assertTrue($auth->dySkipSessionUpdate(false, $user));
	}

	public function testBasicWrongPasswordChallenges()
	{
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'wrong')]);

		$behavior->headerAuthenticate($auth, null);

		self::assertTrue(self::$app->getUser()->getIsGuest());
		self::assertEquals(401, $this->response->getStatusCode());
		self::assertTrue(self::$app->getRequestCompleted());
		self::assertCount(1, $this->response->headers);
		[$header, $replace] = $this->response->headers[0];
		self::assertEquals('WWW-Authenticate: Basic realm="Restricted", charset="UTF-8"', $header);
		self::assertFalse($replace);
	}

	public function testBasicMalformedPayloadChallenges()
	{
		// Invalid base64.
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => 'Basic !!!notbase64!!!']);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());

		// Valid base64, but no colon separator.
		$this->setUp();
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => 'Basic ' . base64_encode('nocolon')]);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testHeaderWithoutSchemeChallenges()
	{
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => 'JustOneToken']);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testUnknownSchemeChallenges()
	{
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => 'Negotiate abcdef']);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testDisabledSchemeChallenges()
	{
		// Bearer credentials offered, but only Basic is enabled.
		[$auth, $behavior] = $this->makeAuth(['HTTP_AUTHORIZATION' => 'Bearer good-token']);
		$behavior->headerAuthenticate($auth, null);
		self::assertTrue(self::$app->getUser()->getIsGuest());
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testNoCredentialsChallengeMode()
	{
		[$auth, $behavior] = $this->makeAuth();
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
		self::assertNotEmpty($this->response->headers);
	}

	public function testNoCredentialsPassThroughMode()
	{
		[$auth, $behavior] = $this->makeAuth([], ['ChallengeOnMissingCredentials' => false]);
		$behavior->headerAuthenticate($auth, null);
		self::assertNotEquals(401, $this->response->getStatusCode());
		self::assertEmpty($this->response->headers);
		self::assertFalse(self::$app->getRequestCompleted());
		self::assertFalse($auth->dyHandleUnauthorized(false));
	}

	public function testPassThroughModeStillChallengesBadCredentials()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'wrong')],
			['ChallengeOnMissingCredentials' => false]
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testRequireHttpsChallengesPlaintext()
	{
		// Valid credentials, but the CLI environment is not HTTPS.
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'demo')],
			['RequireHttps' => true]
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertTrue(self::$app->getUser()->getIsGuest());
		self::assertEquals(401, $this->response->getStatusCode());
	}

	public function testPhpAuthUserFallback()
	{
		[$auth, $behavior] = $this->makeAuth(['PHP_AUTH_USER' => 'Joe', 'PHP_AUTH_PW' => 'demo']);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals('joe', self::$app->getUser()->getName());
		self::assertFalse(self::$app->getUser()->getIsGuest());
	}

	public function testRedirectAuthorizationFallback()
	{
		[$auth, $behavior] = $this->makeAuth(['REDIRECT_HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'demo')]);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals('joe', self::$app->getUser()->getName());
	}

	public function testUserManagerIDOverride()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'demo')],
			['UserManagerID' => 'users']
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals('joe', self::$app->getUser()->getName());
	}

	public function testUserManagerIDInvalidThrows()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => $this->basicHeader('Joe', 'demo')],
			['UserManagerID' => 'ncache']	// resolves to a module that is not an IUserManager
		);
		self::expectException(TConfigurationException::class);
		$behavior->headerAuthenticate($auth, null);
	}

	// ---------------------------------------------------------------- Bearer

	public function testBearerSuccess()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => 'Bearer good-token'],
			['Schemes' => 'bearer', 'TokenStoreID' => 'tokens']
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals('joe', self::$app->getUser()->getName());
		self::assertFalse(self::$app->getUser()->getIsGuest());
	}

	public function testBearerInvalidTokenChallenges()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => 'Bearer bad-token'],
			['Schemes' => 'bearer', 'TokenStoreID' => 'tokens']
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
		[$header] = $this->response->headers[0];
		self::assertEquals('WWW-Authenticate: Bearer realm="Restricted"', $header);
	}

	public function testBearerWithoutStoreChallenges()
	{
		[$auth, $behavior] = $this->makeAuth(
			['HTTP_AUTHORIZATION' => 'Bearer good-token'],
			['Schemes' => 'bearer']	// no TokenStoreID configured
		);
		$behavior->headerAuthenticate($auth, null);
		self::assertEquals(401, $this->response->getStatusCode());
	}

	// ---------------------------------------------------------------- Digest

	/** Issues a nonce through the behavior's private issueNonce(). */
	protected function issueNonce(THttpAuthBehavior $behavior): string
	{
		return PradoUnit::invoke($behavior, 'issueNonce');
	}

	/** Invokes the behavior's private authenticateDigest(). */
	protected function digestAuth(THttpAuthBehavior $behavior, array $directives, string $method = 'GET', string $uri = '/protected'): ?IUser
	{
		return PradoUnit::invoke($behavior, 'authenticateDigest', $this->digestPayload($directives), $method, $uri);
	}

	public function testDigestSha256Success()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);

		$user = $this->digestAuth($behavior, $this->digestDirectives($nonce));

		self::assertInstanceOf(IUser::class, $user);
		self::assertEquals('joe', $user->getName());
		self::assertFalse($user->getIsGuest());
	}

	public function testDigestNonceIsSingleUse()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		$directives = $this->digestDirectives($nonce);

		self::assertNotNull($this->digestAuth($behavior, $directives));
		// Replay of the same nonce must fail.
		self::assertNull($this->digestAuth($behavior, $directives));
	}

	public function testDigestUnknownNonceRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives('fabricated-nonce')));
	}

	public function testDigestNoCacheFailsClosed()
	{
		// No CacheID and no application cache: every nonce is rejected.
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest']);
		$nonce = $this->issueNonce($behavior);
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce)));
	}

	public function testDigestWrongPasswordRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce, 'SHA-256', 'wrongpass')));
	}

	public function testDigestWrongRealmRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce, 'SHA-256', 'demo', '/protected', 'OtherRealm')));
	}

	public function testDigestMissingFieldRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		foreach (['username', 'realm', 'nonce', 'uri', 'response'] as $field) {
			$directives = $this->digestDirectives($nonce);
			unset($directives[$field]);
			self::assertNull($this->digestAuth($behavior, $directives), "Digest must reject a missing '$field'");
		}
	}

	public function testDigestUriMismatchRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		// Directives hash /protected, but the actual request is /other.
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce), 'GET', '/other'));
	}

	public function testDigestAbsoluteUriNormalized()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		// Client hashed and sent an absolute URI; the path component matches the request.
		$uri = 'https://example.com/protected';
		$user = $this->digestAuth($behavior, $this->digestDirectives($nonce, 'SHA-256', 'demo', $uri), 'GET', '/protected');
		self::assertNotNull($user);
		self::assertEquals('joe', $user->getName());
	}

	public function testDigestMd5RejectedByDefault()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		$nonce = $this->issueNonce($behavior);
		self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce, 'MD5')));
	}

	public function testDigestMd5AllowedWhenEnabled()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache', 'AllowMd5Digest' => true]);
		$nonce = $this->issueNonce($behavior);
		$user = $this->digestAuth($behavior, $this->digestDirectives($nonce, 'MD5'));
		self::assertNotNull($user);
		self::assertEquals('joe', $user->getName());
	}

	public function testDigestNonClearPasswordModeRejected()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache']);
		self::$usrMgr->setPasswordMode('MD5');
		try {
			$nonce = $this->issueNonce($behavior);
			self::assertNull($this->digestAuth($behavior, $this->digestDirectives($nonce)));
		} finally {
			self::$usrMgr->setPasswordMode('Clear');
		}
	}

	// ---------------------------------------------------------------- challenge

	public function testChallengeEmitsOneHeaderPerScheme()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'all', 'CacheID' => 'ncache']);
		$behavior->headerAuthenticate($auth, null);

		self::assertEquals(401, $this->response->getStatusCode());
		self::assertCount(3, $this->response->headers);
		[$basic] = $this->response->headers[0];
		[$digest] = $this->response->headers[1];
		[$bearer] = $this->response->headers[2];
		self::assertStringStartsWith('WWW-Authenticate: Basic realm="Restricted"', $basic);
		self::assertStringStartsWith('WWW-Authenticate: Digest realm="Restricted"', $digest);
		self::assertStringContainsString('algorithm=SHA-256', $digest);
		self::assertStringContainsString('qop="auth"', $digest);
		self::assertMatchesRegularExpression('/nonce="[0-9a-f]{32}"/', $digest);
		self::assertEquals('WWW-Authenticate: Bearer realm="Restricted"', $bearer);

		// The issued nonce is stored so the follow-up request can consume it.
		self::assertCount(1, self::$app->getModule('ncache')->data);
	}

	public function testChallengeOmitsDigestWithoutCache()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'all']);
		$behavior->headerAuthenticate($auth, null);

		self::assertEquals(401, $this->response->getStatusCode());
		self::assertCount(2, $this->response->headers);
		$all = implode("\n", array_column($this->response->headers, 0));
		self::assertStringNotContainsString('Digest', $all);
	}

	public function testChallengeAdvertisesMd5WhenAllowed()
	{
		[$auth, $behavior] = $this->makeAuth([], ['Schemes' => 'digest', 'CacheID' => 'ncache', 'AllowMd5Digest' => true]);
		$behavior->headerAuthenticate($auth, null);
		[$digest] = $this->response->headers[0];
		self::assertStringContainsString('algorithm=MD5', $digest);
	}

	// ---------------------------------------------------------------- TUserManager::getDigestHa1

	public function testGetDigestHa1()
	{
		// Clear mode: HA1 is computed from the stored plain password.
		$expected = hash('sha256', 'Joe:Restricted:demo');
		self::assertEquals($expected, self::$usrMgr->getDigestHa1('Joe', 'Restricted', 'sha256'));
		self::assertEquals(md5('Joe:Restricted:demo'), self::$usrMgr->getDigestHa1('Joe', 'Restricted', 'md5'));

		// Unknown user.
		self::assertNull(self::$usrMgr->getDigestHa1('Nobody', 'Restricted', 'sha256'));

		// Non-recoverable password mode cannot produce HA1.
		self::$usrMgr->setPasswordMode('MD5');
		try {
			self::assertNull(self::$usrMgr->getDigestHa1('Joe', 'Restricted', 'sha256'));
		} finally {
			self::$usrMgr->setPasswordMode('Clear');
		}
	}
}
