<?php

/**
 * THttpAuthBehavior class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Behaviors;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\Security\IUser;
use Prado\Security\IUserManager;
use Prado\Security\TAuthManager;
use Prado\TPropertyValue;
use Prado\Util\TBehavior;
use Prado\Util\TCallChain;
use Prado\Web\THttpHeaderName;

/**
 * THttpAuthBehavior class
 *
 * THttpAuthBehavior plugs HTTP-level authentication into PRADO's
 * {@see TAuthManager} as a behavior. It attaches to a TAuthManager instance,
 * registers for the `OnAuthenticate` event that the auth manager raises after
 * its session/cookie pass, and tries each configured scheme in order (Basic,
 * Digest, Bearer) before the request reaches the `OnAuthorization` stage.
 *
 * Why a behavior on TAuthManager:
 * - TAuthManager owns the lifecycle plumbing (session/cookie, expiration).
 *   The behavior adds only the HTTP-header parsing path.
 * - WebDAV and HTTP API clients present credentials per-request, not via a
 *   session cookie. The behavior handles this without modifying TAuthManager.
 * - One TAuthManager instance accepts session auth and HTTP auth simultaneously.
 *
 * Schemes (set via the `Schemes` array-or-comma-string property):
 * - `basic` — `Authorization: Basic base64(user:pass)` validated through
 *   the configured {@see IUserManager::validateUser()}.
 * - `digest` — RFC 7616 challenge/response (SHA-256 by default; MD5 when
 *   `AllowMd5Digest=true`). Nonces are stored in the PRADO cache resolved
 *   from `CacheID`, falling back to the application's default cache. Digest
 *   is unavailable when no cache module exists.
 * - `bearer` — `Authorization: Bearer <token>` validated by an injected
 *   {@see IBearerTokenStore} (configured via `TokenStoreID`).
 *
 * One `WWW-Authenticate` header per enabled scheme is emitted on a 401, per
 * RFC 7235 §4.1.
 *
 * When `ChallengeOnMissingCredentials` is `false`, requests with no
 * `Authorization` header pass through to the normal session/login-redirect
 * flow; only requests that present credentials that are then rejected receive
 * a 401 challenge. Set to `true` (the default) for pure API or WebDAV
 * endpoints where every unauthenticated request must be challenged.
 *
 * The behavior implements two `dy-` hooks for {@see TAuthManager}:
 * - `dyHandleUnauthorized` — returns `true` so TAuthManager's `leave()`
 *   does not replace the 401 + `WWW-Authenticate` headers with a login-page
 *   redirect.
 * - `dySkipSessionUpdate` — returns `true` when the current user was
 *   authenticated via an HTTP header, preventing an unnecessary session write
 *   and session-ID regeneration for stateless clients.
 *
 * Configuration:
 * ```xml
 * <module id="auth" class="Prado\Security\TAuthManager"
 *         UserManager="users">
 *   <behavior name="http-auth"
 *             class="Prado\Security\Behaviors\THttpAuthBehavior"
 *             Schemes="basic, digest"
 *             Realm="myapp"
 *             RequireHttps="true"
 *             ChallengeOnMissingCredentials="true" />
 * </module>
 * ```
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class THttpAuthBehavior extends TBehavior
{
	public const SCHEME_BASIC = 'basic';
	public const SCHEME_DIGEST = 'digest';
	public const SCHEME_BEARER = 'bearer';
	private const SUPPORTED = [self::SCHEME_BASIC, self::SCHEME_DIGEST, self::SCHEME_BEARER];

	/** Default realm advertised in `WWW-Authenticate` challenges. */
	public const DEFAULT_REALM = 'Restricted';

	/** @var array<int, string> active schemes, in challenge order */
	private array $_schemes = [self::SCHEME_BASIC];
	private string $_realm = self::DEFAULT_REALM;
	private string $_userManagerID = '';
	private string $_tokenStoreID = '';
	private string $_cacheID = '';
	private bool $_requireHttps = false;
	private bool $_allowMd5Digest = false;
	private int $_nonceLifetime = 5 * 60;	// 5 minutes
	private bool $_challengeOnMissingCredentials = true;

	/** @var ?IUser user authenticated via HTTP header this request */
	private ?IUser $_httpAuthUser = null;
	/** @var bool set when this behavior has written `WWW-Authenticate` headers and sent 401 */
	private bool $_challengeSent = false;


	/**
	 * @return array<string, string> event-to-handler map
	 */
	public function events(): array
	{
		return self::mergeHandlers(parent::events(), [
			// TAuthManager raises this after its session/cookie pass; we
			// attach here so the HTTP-header path runs in time for the
			// subsequent OnAuthorization step.
			'onAuthenticate' => 'headerAuthenticate',
		]);
	}

	/**
	 * Returns false so that the behavior can be safely attached to any owner
	 * without throwing when `OnAuthenticate` is not one of its declared events.
	 * The handler is a no-op unless the owner is a {@see TAuthManager}, which
	 * is enforced at the top of {@see headerAuthenticate()}.
	 * @return bool always false
	 */
	public function getStrictEvents(): bool
	{
		return false;
	}

	// ---------------------------------------------------------------- accessors

	/** @return array<int, string> active schemes in challenge order */
	public function getSchemes(): array
	{
		return $this->_schemes;
	}

	/**
	 * @param array<int, string>|string $value scheme list (array, comma string, or `'all'`)
	 */
	public function setSchemes($value): void
	{
		if (is_string($value) && strcasecmp(trim($value), 'all') === 0) {
			$this->_schemes = self::SUPPORTED;
			return;
		}
		$value = TPropertyValue::ensureArrayOfType($value, TPropertyValue::TYPE_STRING, TPropertyValue::CONFIG_ARRAY_OF_TYPE);
		foreach ($value as $entry) {
			if (!in_array($entry, self::SUPPORTED, true)) {
				throw new TConfigurationException('Unknown HTTP auth scheme: ' . $entry);
			}
		}
		$this->_schemes = $value;
	}

	/** @return string the realm advertised in `WWW-Authenticate` */
	public function getRealm(): string
	{
		return $this->_realm;
	}

	/**
	 * @param string $value the realm; double-quote and backslash characters are
	 *   stripped because the realm is placed verbatim inside a `quoted-string`
	 *   in the `WWW-Authenticate` header (`realm="<value>"`) and many clients
	 *   misparse escaped characters in that position.
	 */
	public function setRealm($value): void
	{
		$this->_realm = str_replace(['"', '\\'], '', TPropertyValue::ensureString($value));
	}

	/** @return string the module id of an {@see IUserManager} (overrides the AuthManager default) */
	public function getUserManagerID(): string
	{
		return $this->_userManagerID;
	}

	/** @param string $value the module id */
	public function setUserManagerID($value): void
	{
		$this->_userManagerID = TPropertyValue::ensureString($value);
	}

	/** @return string the module id of an {@see IBearerTokenStore} */
	public function getTokenStoreID(): string
	{
		return $this->_tokenStoreID;
	}

	/** @param string $value the module id */
	public function setTokenStoreID($value): void
	{
		$this->_tokenStoreID = TPropertyValue::ensureString($value);
	}

	/** @return string the module id of a PRADO cache used to persist Digest nonces */
	public function getCacheID(): string
	{
		return $this->_cacheID;
	}

	/** @param string $value the module id */
	public function setCacheID($value): void
	{
		$this->_cacheID = TPropertyValue::ensureString($value);
	}

	/** @return bool when true, non-HTTPS requests are rejected before any scheme runs */
	public function getRequireHttps(): bool
	{
		return $this->_requireHttps;
	}

	/** @param bool $value enforce HTTPS */
	public function setRequireHttps($value): void
	{
		$this->_requireHttps = TPropertyValue::ensureBoolean($value);
	}

	/** @return bool when true, the Digest scheme accepts MD5 in addition to SHA-256 */
	public function getAllowMd5Digest(): bool
	{
		return $this->_allowMd5Digest;
	}

	/** @param bool $value allow MD5 Digest */
	public function setAllowMd5Digest($value): void
	{
		$this->_allowMd5Digest = TPropertyValue::ensureBoolean($value);
	}

	/** @return int seconds a Digest nonce remains valid */
	public function getNonceLifetime(): int
	{
		return $this->_nonceLifetime;
	}

	/** @param int $value seconds */
	public function setNonceLifetime($value): void
	{
		$this->_nonceLifetime = max(1, TPropertyValue::ensureInteger($value));
	}

	/**
	 * @return bool when `true`, requests with no `Authorization` header receive a 401
	 *   challenge immediately; when `false`, they pass through to the normal
	 *   session/login-redirect flow and only requests with bad credentials are challenged.
	 */
	public function getChallengeOnMissingCredentials(): bool
	{
		return $this->_challengeOnMissingCredentials;
	}

	/** @param bool $value challenge unauthenticated requests that present no credentials */
	public function setChallengeOnMissingCredentials($value): void
	{
		$this->_challengeOnMissingCredentials = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return ?IUser the user authenticated via an HTTP header in this request,
	 *   or `null` when the current user arrived via session/cookie.
	 */
	protected function getHttpAuthUser(): ?IUser
	{
		return $this->_httpAuthUser;
	}

	/** @param ?IUser $user the HTTP-authenticated user for this request */
	protected function setHttpAuthUser(?IUser $user): void
	{
		$this->_httpAuthUser = $user;
	}

	/** @return bool `true` when this behavior has sent a `WWW-Authenticate` 401 this request */
	protected function getChallengeSent(): bool
	{
		return $this->_challengeSent;
	}

	/** @param bool $value mark whether a 401 challenge has been sent */
	protected function setChallengeSent($value): void
	{
		$this->_challengeSent = TPropertyValue::ensureBoolean($value);
	}

	// ---------------------------------------------------------------- dy- hooks

	/**
	 * Called by {@see TAuthManager::leave()} when the response status is 401.
	 * Returns `true` when this behavior has already sent `WWW-Authenticate`
	 * challenge headers, suppressing TAuthManager's login-page redirect.
	 * @param bool $handled pass-through return value from prior behaviors
	 * @param ?TCallChain $chain the chain of dy- handlers from other behaviors
	 * @return bool `true` to suppress the redirect
	 */
	public function dyHandleUnauthorized(bool $handled, ?TCallChain $chain = null): bool
	{
		$handled = $this->getChallengeSent() || $handled;
		return $chain ? $chain->dyHandleUnauthorized($handled) : $handled;
	}

	/**
	 * Called by {@see TAuthManager::updateSessionUser()} before writing the user
	 * to the session. Returns `true` when `$user` was authenticated via an HTTP
	 * header this request, preventing an unnecessary session write and session-ID
	 * regeneration for stateless clients.
	 * @param bool $skip pass-through return value from prior behaviors
	 * @param IUser $user the user about to be written to the session
	 * @param ?TCallChain $chain the chain of dy- handlers from other behaviors
	 * @return bool `true` to skip the session write
	 */
	public function dySkipSessionUpdate(bool $skip, IUser $user, ?TCallChain $chain = null): bool
	{
		$httpUser = $this->getHttpAuthUser();
		$skip = ($httpUser !== null && $httpUser === $user) || $skip;
		return $chain ? $chain->dySkipSessionUpdate($skip, $user) : $skip;
	}

	// ---------------------------------------------------------------- handler

	/**
	 * Main entry point — tries each configured scheme until one authenticates a
	 * non-guest user. On success the authenticated user is installed on the
	 * application; session writes are suppressed via `dySkipSessionUpdate`.
	 *
	 * On failure:
	 * - If credentials were presented and rejected, a 401 challenge is sent.
	 * - If no credentials were presented and `ChallengeOnMissingCredentials`
	 *   is `true` (the default), a 401 challenge is sent.
	 * - If no credentials were presented and `ChallengeOnMissingCredentials`
	 *   is `false`, the method returns without sending a challenge, allowing
	 *   the normal session/login-redirect flow to proceed.
	 *
	 * @param object $sender the TAuthManager raising OnAuthenticate
	 * @param mixed $param event parameter
	 */
	public function headerAuthenticate(object $sender, $param): void
	{
		if (!$sender instanceof TAuthManager) {
			return;
		}
		$app = $sender->getApplication();
		if ($app === null) {
			return;
		}
		// Session pass already happened; skip if a real user is set.
		$currentUser = $app->getUser();
		if ($currentUser instanceof IUser && !$currentUser->getIsGuest()) {
			return;
		}
		$request = $app->getRequest();
		$headerLine = $this->readAuthorizationHeader();

		if ($this->getRequireHttps() && !$this->isHttps($request)) {
			// Refuse to read credentials over plaintext; challenge anyway
			// so a client knows to retry with TLS.
			$this->challengeAndFail($sender);
			return;
		}

		$credentialsPresented = $headerLine !== null;
		$user = null;
		if ($credentialsPresented) {
			[$scheme, $payload] = $this->splitHeader($headerLine);
			if ($scheme !== null && in_array($scheme, $this->getSchemes(), true)) {
				$user = match ($scheme) {
					self::SCHEME_BASIC => $this->authenticateBasic($payload),
					self::SCHEME_DIGEST => $this->authenticateDigest($payload, $request->getRequestType(), $request->getRequestUri()),
					self::SCHEME_BEARER => $this->authenticateBearer($payload),
					default => null,
				};
			}
		}

		if ($user instanceof IUser && !$user->getIsGuest()) {
			$this->setHttpAuthUser($user);
			$app->setUser($user);
			// Session write is intentionally skipped for stateless HTTP-auth clients.
			// TAuthManager::updateSessionUser() checks dySkipSessionUpdate(), which
			// this behavior answers true for $_httpAuthUser.
			return;
		}

		if (!$credentialsPresented && !$this->getChallengeOnMissingCredentials()) {
			// Pass through to the normal session/login-redirect flow.
			return;
		}

		// Credentials presented and rejected, or unauthenticated request in challenge mode.
		$this->challengeAndFail($sender);
	}

	// ---------------------------------------------------------------- Basic

	private function authenticateBasic(string $payload): ?IUser
	{
		$decoded = base64_decode($payload, true);
		if ($decoded === false || !str_contains($decoded, ':')) {
			return null;
		}
		[$user, $pass] = explode(':', $decoded, 2);
		$um = $this->resolveUserManager();
		if (!$um->validateUser($user, $pass)) {
			return null;
		}
		return $this->loadUser($um, $user);
	}

	// ---------------------------------------------------------------- Bearer

	private function authenticateBearer(string $payload): ?IUser
	{
		$store = $this->resolveTokenStore();
		if ($store === null) {
			return null;
		}
		return $store->resolveToken(trim($payload));
	}

	// ---------------------------------------------------------------- Digest

	/**
	 * RFC 7616 Digest. Supports SHA-256 by default; MD5 only when
	 * `AllowMd5Digest=true`. Nonces are single-use and stored in the resolved
	 * cache module. Digest is rejected outright when no cache is available.
	 *
	 * The user manager must implement {@see IDigestAuthUserManager}.
	 *
	 * @param string $payload the header text after `Digest `
	 * @param string $method the HTTP method (needed for the response hash)
	 * @param string $requestUri the actual request URI for RFC 7616 §3.4 validation
	 */
	private function authenticateDigest(string $payload, string $method, string $requestUri): ?IUser
	{
		$d = $this->parseDigest($payload);
		$required = ['username', 'realm', 'nonce', 'uri', 'response'];
		foreach ($required as $k) {
			if (!isset($d[$k]) || $d[$k] === '') {
				return null;
			}
		}
		if ($d['realm'] !== $this->getRealm()) {
			return null;
		}
		// RFC 7616 §3.4: the URI in the Authorization header must match the request URI.
		// Normalize absolute URIs (http://host/path?q) to their path+query component.
		$clientUri = $d['uri'];
		if (str_contains($clientUri, '://')) {
			$p = parse_url($clientUri);
			$clientUri = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
		}
		if ($clientUri !== $requestUri) {
			return null;
		}
		$algo = strtolower($d['algorithm'] ?? 'md5');
		if ($algo === 'sha-256' || $algo === 'sha-256-sess') {
			$hash = fn ($s) => hash('sha256', $s);
		} elseif (($algo === 'md5' || $algo === 'md5-sess') && $this->getAllowMd5Digest()) {
			$hash = fn ($s) => md5($s);
		} else {
			return null;
		}
		if (!$this->consumeNonce($d['nonce'])) {
			return null;
		}
		$um = $this->resolveUserManager();
		if (!($um instanceof IDigestAuthUserManager)) {
			return null;
		}
		$hashAlgo = ($algo === 'sha-256' || $algo === 'sha-256-sess') ? 'sha256' : 'md5';
		$ha1 = $um->getDigestHa1($d['username'], $this->getRealm(), $hashAlgo);
		if ($ha1 === null) {
			return null;
		}
		$ha2 = $hash($method . ':' . $d['uri']);
		$qop = $d['qop'] ?? null;
		if ($qop === 'auth' || $qop === 'auth-int') {
			$response = $hash("$ha1:{$d['nonce']}:{$d['nc']}:{$d['cnonce']}:$qop:$ha2");
		} else {
			$response = $hash("$ha1:{$d['nonce']}:$ha2");
		}
		if (!hash_equals($response, (string) $d['response'])) {
			return null;
		}
		return $this->loadUser($um, $d['username']);
	}

	/**
	 * @param string $raw the directive text after `Digest `
	 * @return array<string, string>
	 */
	private function parseDigest(string $raw): array
	{
		$out = [];
		$pattern = '/(\w+)\s*=\s*(?:"([^"]*)"|([^,\s]+))/';
		if (preg_match_all($pattern, $raw, $m, PREG_SET_ORDER)) {
			foreach ($m as $entry) {
				$out[strtolower($entry[1])] = $entry[2] !== '' ? $entry[2] : ($entry[3] ?? '');
			}
		}
		return $out;
	}

	private function issueNonce(): string
	{
		$nonce = bin2hex(random_bytes(16));
		$cache = $this->resolveCache();
		if ($cache !== null) {
			$cache->set($this->nonceKey($nonce), 1, $this->getNonceLifetime());
		}
		return $nonce;
	}

	private function consumeNonce(string $nonce): bool
	{
		$cache = $this->resolveCache();
		if ($cache === null) {
			// No cache available — fail closed. Accepting unknown nonces would
			// defeat replay protection entirely. Configure CacheID or an
			// application-level cache module to use Digest auth.
			return false;
		}
		$key = $this->nonceKey($nonce);
		if ($cache->get($key) === false) {
			return false;
		}
		$cache->delete($key);
		return true;
	}

	private function nonceKey(string $nonce): string
	{
		return 'prado.http.digest.nonce.' . $nonce;
	}

	// ---------------------------------------------------------------- 401

	/**
	 * Sends a 401 response with one `WWW-Authenticate` challenge header per
	 * enabled scheme (RFC 7235 §4.1) and terminates the request.
	 *
	 * Each header is appended without replacement so that all configured
	 * schemes survive in the response. Sets `$_challengeSent` so that
	 * `dyHandleUnauthorized` suppresses TAuthManager's login-page redirect.
	 * @param TAuthManager $auth the bound TAuthManager
	 */
	private function challengeAndFail(TAuthManager $auth): void
	{
		$this->setChallengeSent(true);
		$app = Prado::getApplication();
		if ($app === null) {
			return;
		}
		$response = $app->getResponse();
		$response->setStatusCode(401, 'Unauthorized');
		$realm = $this->getRealm();
		$hasCache = $this->resolveCache() !== null;
		foreach ($this->getSchemes() as $scheme) {
			$header = match ($scheme) {
				self::SCHEME_BASIC => sprintf('Basic realm="%s", charset="UTF-8"', $realm),
				// Digest is omitted from the challenge when no cache is available:
				// issueNonce() would generate a nonce it cannot store, leaving the
				// client with a nonce that consumeNonce() will never find.
				self::SCHEME_DIGEST => $hasCache ? sprintf(
					'Digest realm="%s", qop="auth", algorithm=%s, nonce="%s"',
					$realm,
					$this->getAllowMd5Digest() ? 'MD5' : 'SHA-256',
					$this->issueNonce()
				) : null,
				self::SCHEME_BEARER => sprintf('Bearer realm="%s"', $realm),
				default => null,
			};
			if ($header !== null) {
				// $replace = false — RFC 7235 §4.1 permits (and requires) multiple
				// WWW-Authenticate headers when more than one scheme is active.
				$response->appendHeader(THttpHeaderName::WWWAuthenticate . ': ' . $header, false);
			}
		}
		$app->completeRequest();
	}

	// ---------------------------------------------------------------- helpers

	/**
	 * Returns a server variable, encapsulating direct `$_SERVER` access so
	 * subclasses and tests can override the request environment.
	 * @param string $name the server variable name.
	 * @param ?string $default value returned when the variable is absent.
	 * @return ?string the server variable value, or $default when unset.
	 * @since 4.4.0
	 */
	protected function getServerVariable(string $name, ?string $default = null): ?string
	{
		return isset($_SERVER[$name]) ? (string) $_SERVER[$name] : $default;
	}

	private function readAuthorizationHeader(): ?string
	{
		// CGI exposes the Authorization header as the `HTTP_`-prefixed,
		// uppercased, underscore-separated server variable (and a REDIRECT_
		// copy when mod_rewrite is involved).
		$serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', THttpHeaderName::Authorization));
		$value = $this->getServerVariable($serverKey) ?? $this->getServerVariable('REDIRECT_' . $serverKey);
		if ($value === null && ($authUser = $this->getServerVariable('PHP_AUTH_USER')) !== null) {
			$value = 'Basic ' . base64_encode($authUser . ':' . ($this->getServerVariable('PHP_AUTH_PW') ?? ''));
		}
		if ($value === null && function_exists('apache_request_headers')) {
			$h = apache_request_headers();
			$value = $h[THttpHeaderName::Authorization] ?? $h[strtolower(THttpHeaderName::Authorization)] ?? null;
		}
		return is_string($value) && $value !== '' ? $value : null;
	}

	/** @return array{0: ?string, 1: string} */
	private function splitHeader(string $line): array
	{
		$parts = explode(' ', $line, 2);
		if (count($parts) !== 2) {
			return [null, ''];
		}
		return [strtolower($parts[0]), $parts[1]];
	}

	private function isHttps($request): bool
	{
		if (method_exists($request, 'getIsSecureConnection')) {
			return (bool) $request->getIsSecureConnection();
		}
		$https = $this->getServerVariable('HTTPS', '');
		return $https !== '' && strcasecmp($https, 'off') !== 0;
	}

	private function resolveUserManager(): IUserManager
	{
		$id = $this->getUserManagerID();
		if ($id !== '') {
			$module = Prado::getApplication()?->getModule($id);
			if ($module instanceof IUserManager) {
				return $module;
			}
			throw new TConfigurationException('THttpAuthBehavior: UserManagerID "' . $id . '" did not resolve to an IUserManager');
		}
		$owner = $this->getOwner();
		if ($owner instanceof TAuthManager) {
			$um = $owner->getUserManager();
			if ($um instanceof IUserManager) {
				return $um;
			}
		}
		throw new TConfigurationException('THttpAuthBehavior: no UserManager available');
	}

	private function resolveTokenStore(): ?IBearerTokenStore
	{
		$id = $this->getTokenStoreID();
		if ($id === '') {
			return null;
		}
		$module = Prado::getApplication()?->getModule($id);
		return $module instanceof IBearerTokenStore ? $module : null;
	}

	/**
	 * Resolves the cache module for Digest nonce storage.
	 * Checks the explicitly configured `CacheID` first, then falls back to
	 * the application's default cache. Returns `null` only when neither exists.
	 */
	private function resolveCache(): ?\Prado\Caching\ICache
	{
		$id = $this->getCacheID();
		if ($id !== '') {
			$module = Prado::getApplication()?->getModule($id);
			if ($module instanceof \Prado\Caching\ICache) {
				return $module;
			}
		}
		return Prado::getApplication()?->getCache() ?? null;
	}

	private function loadUser(IUserManager $um, string $username): ?IUser
	{
		$user = $um->getUser($username);
		return $user instanceof IUser ? $user : null;
	}
}
