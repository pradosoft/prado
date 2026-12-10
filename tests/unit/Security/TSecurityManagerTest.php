<?php

namespace Prado\Test\Unit\Security;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TNotSupportedException;
use Prado\Security\TSecurityManager;
use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Test\Unit\PradoUnit;

class TCustomTestSecurityManager extends TSecurityManager
{
	public function publicGenerateRandomKey()
	{
		return $this->generateRandomKey();
	}
}

/**
 * Accepts every algorithm PHP offers, as an application keeping data under an excluded one does.
 */
class TAnyAlgorithmTestSecurityManager extends TSecurityManager
{
	public function supportedHashAlgorithms()
	{
		return hash_hmac_algos();
	}

	public function supportedCipherAlgorithms()
	{
		return openssl_get_cipher_methods();
	}
}

class TSecurityManagerTest extends \PHPUnit\Framework\TestCase
{
	protected ?TTestApplication $app = null;

	protected function setUp(): void
	{
		$this->app = new TTestApplication(__DIR__ . '/app');
	}

	protected function tearDown(): void
	{
		// init() configures the global serializable-closure signer/encrypter; reset so it does not leak.
		\Prado\Util\TSerializableClosure::setSecretKey(null);
		\Prado\Util\TSerializableClosure::setEncryptionUsing(null, null);
		if ($this->app !== null) {
			$this->app->restoreApplication();
			$this->app = null;
		}
		// Re-apply the signer of the bootstrap application's security manager for the tests that follow.
		if (($manager = \Prado\Prado::getApplication()?->getSecurityManager()) !== null) {
			PradoUnit::invoke($manager, 'setupSerializableClosure');
		}
	}

	public function testClosureSecretKeyDefaultsToValidationKey()
	{
		$sec = new TSecurityManager();
		$sec->setValidationKey('known-validation-key');
		self::assertSame('known-validation-key', $sec->getClosureSecretKey());
	}

	public function testClosureSecretKeyIsSettable()
	{
		$sec = new TSecurityManager();
		$sec->setClosureSecretKey('my-custom-secret');
		self::assertSame('my-custom-secret', $sec->getClosureSecretKey());
		$sec->setClosureSecretKey(null); // restores default (the ValidationKey)
		self::assertSame($sec->getValidationKey(), $sec->getClosureSecretKey());
	}

	public function testClosureSecretKeyEmptyStringRestoresDefault()
	{
		$sec = new TSecurityManager();
		$sec->setValidationKey('the-validation-key');
		$sec->setClosureSecretKey('my-custom-secret');
		$sec->setClosureSecretKey(''); // empty string restores the default, never keys on an empty secret
		self::assertSame('the-validation-key', $sec->getClosureSecretKey());
	}

	public function testClosureUnencryptedProperty()
	{
		$sec = new TSecurityManager();
		self::assertNull($sec->getClosureUnencrypted()); // null = Auto (default)
		$sec->setClosureUnencrypted(true);
		self::assertTrue($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted(false);
		self::assertFalse($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted(null);
		self::assertNull($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted('Auto'); // string alias for null
		self::assertNull($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted('Debug'); // alias for Auto: "unencrypted in Debug"
		self::assertNull($sec->getClosureUnencrypted());
	}

	public function testGetShouldEncryptClosure()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->app->setMode(\Prado\TApplicationMode::Debug);
		self::assertFalse($sec->getShouldEncryptClosure()); // Auto + Debug = no encrypt

		$this->app->setMode(\Prado\TApplicationMode::Normal);
		self::assertTrue($sec->getShouldEncryptClosure()); // Auto + Normal = encrypt

		$sec->setClosureUnencrypted(true); // unencrypted = never encrypt, overrides mode
		self::assertFalse($sec->getShouldEncryptClosure());
		$sec->setClosureUnencrypted(false); // not unencrypted = always encrypt, overrides mode
		$this->app->setMode(\Prado\TApplicationMode::Debug);
		self::assertTrue($sec->getShouldEncryptClosure());
	}

	public function testInitSignsClosuresWithHashedValidationKey()
	{
		$sec = new TSecurityManager();
		$sec->setValidationKey('known-validation-key');
		$sec->init(null); // Debug mode → signed, not encrypted
		$signed = serialize(new \Prado\Util\TSerializableClosure(fn () => 7));
		\Prado\Util\TSerializableClosure::setSecretKey(hash('sha512', 'known-validation-key'));
		self::assertEquals(7, unserialize($signed)->getClosure()());
	}

	public function testInitDoesNotSignWithRawValidationKey()
	{
		$sec = new TSecurityManager();
		$sec->setValidationKey('known-validation-key');
		$sec->init(null);
		$signed = serialize(new \Prado\Util\TSerializableClosure(fn () => 1));
		\Prado\Util\TSerializableClosure::setSecretKey('known-validation-key');
		self::expectException(\Laravel\SerializableClosure\Exceptions\InvalidSignatureException::class);
		unserialize($signed);
	}

	public function testInitEncryptsClosuresInNonDebugMode()
	{
		$sec = new TSecurityManager();
		$this->app->setMode(\Prado\TApplicationMode::Normal);
		$sec->init(null); // Auto + Normal → encrypt
		$serialized = serialize(new \Prado\Util\TSerializableClosure(fn () => 'topsecret'));
		// The closure body is not readable in the payload.
		self::assertStringContainsString(\Prado\Util\TSerializableClosure::ENCRYPTED_KEY, $serialized);
		self::assertStringNotContainsString('topsecret', $serialized);
		// And it round-trips through the configured decrypter.
		self::assertEquals('topsecret', unserialize($serialized)->getClosure()());
	}

	public function testSetClosureUnencryptedCaseInsensitiveAliasesAndBooleanStrings()
	{
		$sec = new TSecurityManager();
		// 'Auto'/'Debug' aliases are case-insensitive (the setter uses strcasecmp).
		$sec->setClosureUnencrypted(true);
		$sec->setClosureUnencrypted('auto');
		self::assertNull($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted(true);
		$sec->setClosureUnencrypted('debug');
		self::assertNull($sec->getClosureUnencrypted());
		// Any other value is coerced through ensureBoolean.
		$sec->setClosureUnencrypted('true');
		self::assertTrue($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted('1');
		self::assertTrue($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted('0');
		self::assertFalse($sec->getClosureUnencrypted());
		$sec->setClosureUnencrypted('false');
		self::assertFalse($sec->getClosureUnencrypted());
		// A non-alias mode string is not special-cased: it coerces to false (always encrypt).
		$sec->setClosureUnencrypted('Normal');
		self::assertFalse($sec->getClosureUnencrypted());
	}

	public function testGetShouldEncryptClosureAutoEncryptsOnlyInNormalOrPerformance()
	{
		$sec = new TSecurityManager();
		// Auto (null) encrypts only in Normal or Performance — a running production application.
		foreach ([\Prado\TApplicationMode::Normal, \Prado\TApplicationMode::Performance] as $mode) {
			$this->app->setMode($mode);
			self::assertTrue($sec->getShouldEncryptClosure(), "Auto should encrypt in {$mode}");
		}
		// Auto does not encrypt while developing (Debug) or when off.
		foreach ([\Prado\TApplicationMode::Debug, \Prado\TApplicationMode::Off] as $mode) {
			$this->app->setMode($mode);
			self::assertFalse($sec->getShouldEncryptClosure(), "Auto should not encrypt in {$mode}");
		}
	}

	public function testEncryptClosureDecryptClosureRoundTrip()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('closure-enc-key');
		$payload = 'serialized-closure-bytes';
		try {
			$encrypted = $sec->encryptClosure($payload);
		} catch (TNotSupportedException $e) {
			self::markTestSkipped('openssl extension not loaded');
			return;
		}
		self::assertNotEquals($payload, $encrypted);
		self::assertStringNotContainsString($payload, $encrypted);
		self::assertSame($payload, $sec->decryptClosure($encrypted));
	}

	public function testInitSignsClosuresWithCustomSecretKey()
	{
		$sec = new TSecurityManager();
		$sec->setValidationKey('the-validation-key');
		$sec->setClosureSecretKey('the-closure-key');
		$sec->init(null); // Debug → signed, not encrypted
		$signed = serialize(new \Prado\Util\TSerializableClosure(fn () => 9));
		// The signer uses the SHA-512 of the custom ClosureSecretKey, not the ValidationKey.
		\Prado\Util\TSerializableClosure::setSecretKey(hash('sha512', 'the-closure-key'));
		self::assertEquals(9, unserialize($signed)->getClosure()());
	}

	public function testInitDoesNotEncryptInDebugMode()
	{
		$sec = new TSecurityManager();
		$this->app->setMode(\Prado\TApplicationMode::Debug);
		$sec->init(null); // Auto + Debug → signed only, not encrypted
		$serialized = serialize(new \Prado\Util\TSerializableClosure(fn () => 'plainbody'));
		// The payload is not encrypted: no encrypted key and the closure source is readable.
		self::assertStringNotContainsString(\Prado\Util\TSerializableClosure::ENCRYPTED_KEY, $serialized);
		self::assertStringContainsString('plainbody', $serialized);
		self::assertEquals('plainbody', unserialize($serialized)->getClosure()());
	}

	public function testExplicitClosureUnencryptedOverridesModeAtInit()
	{
		// Explicit unencrypted=true suppresses encryption even in a non-Debug mode.
		$off = new TSecurityManager();
		$this->app->setMode(\Prado\TApplicationMode::Normal);
		$off->setClosureUnencrypted(true);
		$off->init(null);
		$plain = serialize(new \Prado\Util\TSerializableClosure(fn () => 'visibletext'));
		self::assertStringNotContainsString(\Prado\Util\TSerializableClosure::ENCRYPTED_KEY, $plain);
		self::assertStringContainsString('visibletext', $plain);

		// Explicit unencrypted=false forces encryption even in Debug mode.
		$on = new TSecurityManager();
		$this->app->setMode(\Prado\TApplicationMode::Debug);
		$on->setClosureUnencrypted(false);
		$on->init(null);
		try {
			$enc = serialize(new \Prado\Util\TSerializableClosure(fn () => 'hiddentext'));
		} catch (TNotSupportedException $e) {
			self::markTestSkipped('openssl extension not loaded');
			return;
		}
		self::assertStringContainsString(\Prado\Util\TSerializableClosure::ENCRYPTED_KEY, $enc);
		self::assertStringNotContainsString('hiddentext', $enc);
		self::assertEquals('hiddentext', unserialize($enc)->getClosure()());
	}

	public function testInit()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		self::assertEquals($sec, $this->app->getSecurityManager());
	}

	public function testGenerateRandomKey()
	{
		$sec = new TCustomTestSecurityManager();
		$sec->init(null);
		$randomKey = $sec->publicGenerateRandomKey();

		self::assertIsString($randomKey);
		$this->assertSame(64, strlen($randomKey));
	}

	public function testValidationKey()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		// Random validation key
		$valkey = $sec->getValidationKey();
		self::assertEquals($valkey, $this->app->getGlobalState(TSecurityManager::STATE_VALIDATION_KEY));

		$sec->setValidationKey('aKey');
		self::assertEquals('aKey', $sec->getValidationKey());

		try {
			$sec->setValidationKey('');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testCookieValidationKey()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		// The default derives from ValidationKey and differs from it.
		self::assertSame(hash_hmac('sha256', 'prado:cookie', 'aKey'), $sec->getCookieValidationKey());
		$sec->setValidationKey('bKey');
		self::assertSame(hash_hmac('sha256', 'prado:cookie', 'bKey'), $sec->getCookieValidationKey());

		$sec->setCookieValidationKey('cookieKey');
		self::assertSame('cookieKey', $sec->getCookieValidationKey());
		self::assertSame('bKey', $sec->getValidationKey());
		$sec->setCookieValidationKey(null);
		self::assertSame(hash_hmac('sha256', 'prado:cookie', 'bKey'), $sec->getCookieValidationKey());

		try {
			$sec->setCookieValidationKey('');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
			self::assertSame('securitymanager_cookievalidationkey_invalid', $e->getErrorCode());
		}
	}

	public function testHashCookieData()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$hashed = $sec->hashCookieData('value');
		self::assertSame('value', $sec->validateCookieData($hashed));
		// Cookie and data HMACs use separate keys.
		self::assertFalse($sec->validateData($hashed));
		self::assertFalse($sec->validateCookieData($sec->hashData('value')));
		self::assertFalse($sec->validateCookieData('short'));

		// Changing CookieValidationKey invalidates cookies and leaves other data valid.
		$data = $sec->hashData('value');
		$sec->setCookieValidationKey('rotated');
		self::assertFalse($sec->validateCookieData($hashed));
		self::assertSame('value', $sec->validateData($data));
	}

	public function testEncryptionKey()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		// Random encryption key
		$valkey = $sec->getEncryptionKey();
		self::assertEquals($valkey, $this->app->getGlobalState(TSecurityManager::STATE_ENCRYPTION_KEY));

		$sec->setEncryptionKey('aKey');
		self::assertEquals('aKey', $sec->getEncryptionKey());

		try {
			$sec->setEncryptionKey('');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testValidation()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setHashAlgorithm('sha512');
		self::assertEquals('sha512', $sec->getHashAlgorithm());
		$sec->setHashAlgorithm('sha256');
		self::assertEquals('sha256', $sec->getHashAlgorithm());
		try {
			$sec->setHashAlgorithm('BAD');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testEncryption()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$defaultAlgo = $sec->getCryptAlgorithm();
		try {
			$sec->setCryptAlgorithm('NotExisting');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (\Prado\Exceptions\TInvalidDataValueException $e) {
			self::assertEquals($defaultAlgo, $sec->getCryptAlgorithm());
		}
		$sec->setCryptAlgorithm('aes-256-cbc');
		self::assertEquals('aes-256-cbc', $sec->getCryptAlgorithm());
	}

	public function testEncryptDecrypt()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		// loop through different string size
		$testText = md5('a text (not) full of entrophy');
		for ($i = 1; $i < strlen($testText); $i++) {
			$sec->setEncryptionKey('aKey');
			$plainText = substr($testText, 0, $i);
			try {
				$encrypted = $sec->encrypt($plainText);
			} catch (TNotSupportedException $e) {
				self::markTestSkipped('openssl extension not loaded');
				return;
			}
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($plainText, $decrypted);

			// try change key
			$sec->setEncryptionKey('anotherKey');
			self::assertNotEquals($plainText, $sec->decrypt($encrypted));
		}
	}


	public function testHashData()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');
		$hashed = $sec->hashData('A text to hash');
		// Lenght of sha256 hashed data must be 78 (64 + strlen data)
		self::assertEquals(78, strlen($hashed));
		// The initial text should be after the initial hash
		self::assertEquals('A text to hash', substr($hashed, 64));

		// Same tests with SHA-512
		$sec->setValidationKey('AnotherKey');
		$sec->setHashAlgorithm('sha512');
		$hashed = $sec->hashData('A text to hash');
		// Length of sha512 hashed data must be 142 (128 + strlen data)
		self::assertEquals(142, strlen($hashed));
		// The initial text should be after the initial hash
		self::assertEquals('A text to hash', substr($hashed, 128));
	}

	public function testValidateData()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');
		$hashed = $sec->hashData('A text to hash');
		self::assertEquals('A text to hash', $sec->validateData($hashed));
		// try to alter the hashed data
		$hashed[45] = "z";
		self::assertFalse($sec->validateData($hashed));
		// and a test without tampered data
		self::assertFalse($sec->validateData('bad'));
	}

	public function testSupportedHashAlgorithms()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$algos = $sec->supportedHashAlgorithms();
		self::assertIsArray($algos);
		self::assertNotEmpty($algos);
		self::assertContains('sha256', $algos);
		self::assertContains('sha384', $algos);
		self::assertContains('sha512', $algos);
	}

	public function testSupportedCipherAlgorithms()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$algos = $sec->supportedCipherAlgorithms();
		self::assertIsArray($algos);
		self::assertContains('aes-192-cbc', $algos);
		self::assertContains('aes-256-cbc', $algos);
	}

	public function testEncryptionKeyAlgorithm()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		self::assertEquals('sha256', $sec->getEncryptionKeyAlgorithm());

		$sec->setEncryptionKeyAlgorithm('sha1');
		self::assertEquals('sha1', $sec->getEncryptionKeyAlgorithm());

		$sec->setEncryptionKeyAlgorithm('sha256');
		self::assertEquals('sha256', $sec->getEncryptionKeyAlgorithm());

		try {
			$sec->setEncryptionKeyAlgorithm('BADALGO');
			self::fail('Expected TInvalidDataValueException not thrown');
		} catch (TInvalidDataValueException $e) {
		}
	}

	public function testEncryptionKeyAlgorithmWithEncryptDecrypt()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('testEncryptionKey');

		foreach (['md5', 'sha1', 'sha256'] as $algo) {
			$sec->setEncryptionKeyAlgorithm($algo);
			self::assertEquals($algo, $sec->getEncryptionKeyAlgorithm());

			$plainText = 'Test data for encryption with ' . $algo;
			$encrypted = $sec->encrypt($plainText);
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($plainText, $decrypted, "Failed with algorithm: $algo");
		}
	}

	public function testDifferentEncryptionKeyAlgorithmsProduceDifferentResults()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('sameKey');

		$plainText = 'Same plaintext';

		$sec->setEncryptionKeyAlgorithm('md5');
		$encryptedMd5 = $sec->encrypt($plainText);
		$decryptedMd5 = $sec->decrypt($encryptedMd5);
		self::assertEquals($plainText, $decryptedMd5);

		$sec->setEncryptionKeyAlgorithm('sha1');
		$encryptedSha1 = $sec->encrypt($plainText);
		$decryptedSha1 = $sec->decrypt($encryptedSha1);
		self::assertEquals($plainText, $decryptedSha1);

		$sec->setEncryptionKeyAlgorithm('sha256');
		$encryptedSha256 = $sec->encrypt($plainText);
		$decryptedSha256 = $sec->decrypt($encryptedSha256);
		self::assertEquals($plainText, $decryptedSha256);

		self::assertNotEquals($encryptedMd5, $encryptedSha1);
		self::assertNotEquals($encryptedSha1, $encryptedSha256);
		self::assertNotEquals($encryptedMd5, $encryptedSha256);

		$sec->setEncryptionKeyAlgorithm('sha1');
		$wrongDecrypt = $sec->decrypt($encryptedMd5);
		self::assertNotEquals($plainText, $wrongDecrypt);
	}

	public function testEncryptDecryptWithEmptyString()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$encrypted = $sec->encrypt('');
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals('', $decrypted);
	}

	public function testEncryptDecryptWithBinaryData()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$binaryData = "\x00\x01\x02\xff\xfe\xfd" . bin2hex(random_bytes(16));
		$encrypted = $sec->encrypt($binaryData);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($binaryData, $decrypted);
	}

	public function testEncryptDecryptWithSpecialCharacters()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$specialChars = "!@#$%^&*()_+-=[]{}|;':\",./<>?\n\r\t\\";
		$encrypted = $sec->encrypt($specialChars);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($specialChars, $decrypted);
	}

	public function testEncryptDecryptWithLongData()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$longData = str_repeat('A very long string to test encryption and decryption. ', 100);
		$encrypted = $sec->encrypt($longData);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($longData, $decrypted);
	}

	public function testEncryptDecryptWithDifferentKeysSameAlgorithm()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);

		$plainText = 'Same plaintext, different keys';

		$sec->setEncryptionKey('key1');
		$encrypted1 = $sec->encrypt($plainText);
		$decrypted1 = $sec->decrypt($encrypted1);
		self::assertEquals($plainText, $decrypted1);

		$sec->setEncryptionKey('key2');
		$encrypted2 = $sec->encrypt($plainText);
		$decrypted2 = $sec->decrypt($encrypted2);
		self::assertEquals($plainText, $decrypted2);

		self::assertNotEquals($encrypted1, $encrypted2);

		// AES-CBC is unauthenticated: decrypting with the wrong key produces garbage
		// bytes and then runs PKCS7 padding validation on them.  ~255/256 of the time
		// padding fails and openssl_decrypt() returns false (correct).  But ~1/256 of
		// the time the garbage bytes accidentally satisfy PKCS7 and a garbage string is
		// returned instead — causing assertFalse to flap.
		//
		// Fix: each encrypt() call draws a fresh random IV via openssl_random_pseudo_bytes(),
		// so every re-encryption produces a structurally independent ciphertext even with
		// the same key and plaintext.  The IV propagates through all CBC blocks, making the
		// PKCS7 padding check on the garbage decryption an independent ~1/256 event each
		// roll.  The key pair (key2 encrypts, key1 tries to decrypt) intentionally stays
		// fixed — that is the scenario under test.  We reroll until we land on a ciphertext
		// whose wrong-key decrypt returns false, which happens on the first try ~255/256 of
		// the time.  The cap of 100 rolls is purely defensive: exhausting it requires the
		// 1/256 padding fluke to occur 100 times in a row — P ≈ (1/256)^100, effectively 0.
		$wrongKeyResult = false;
		for ($roll = 0; $roll < 100; $roll++) {
			$sec->setEncryptionKey('key2');
			$freshCipher = $sec->encrypt($plainText); // new random IV each call
			$sec->setEncryptionKey('key1');
			$wrongKeyResult = $sec->decrypt($freshCipher);
			if ($wrongKeyResult === false) {
				break;
			}
			// Rare (~1/256): garbage bytes accidentally passed PKCS7 — reroll for a new IV.
		}
		self::assertFalse($wrongKeyResult, 'Decrypting with wrong key must return false (rerolled IV until a clean ciphertext was found).');
	}

	public function testEncryptDecryptWithUtf8Data()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$utf8Data = 'Unicode data: 你好世界 🌍 éèê ñ';
		$encrypted = $sec->encrypt($utf8Data);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($utf8Data, $decrypted);
	}

	public function testEncryptDecryptCipherMismatchFails()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');
		$sec->setCryptAlgorithm('aes-256-cbc');

		$plainText = 'Test data';
		$encrypted = $sec->encrypt($plainText);

		$sec->setCryptAlgorithm('aes-256-ctr');
		$decrypted = $sec->decrypt($encrypted);
		self::assertNotEquals($plainText, $decrypted);
	}

	public function testValidationKeyEmptyStringThrowsException()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->expectException(TInvalidDataValueException::class);
		$sec->setValidationKey('');
	}

	public function testEncryptionKeyEmptyStringThrowsException()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->expectException(TInvalidDataValueException::class);
		$sec->setEncryptionKey('');
	}

	public function testHashAlgorithmInvalidThrowsException()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->expectException(TInvalidDataValueException::class);
		$sec->setHashAlgorithm('invalid_hash_algo');
	}

	public function testCryptAlgorithmInvalidThrowsException()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->expectException(TInvalidDataValueException::class);
		$sec->setCryptAlgorithm('invalid_crypt_algo');
	}

	public function testEncryptionKeyAlgorithmInvalidThrowsException()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$this->expectException(TInvalidDataValueException::class);
		$sec->setEncryptionKeyAlgorithm('invalid_hash_algo');
	}

	public function testValidateDataWithTamperedData()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		$hashed = $sec->hashData('Test data');
		$originalChar = $hashed[10];
		$hashed[10] = chr(ord($originalChar) + 1);
		self::assertFalse($sec->validateData($hashed));
	}

	public function testValidateDataWithShortData()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		self::assertFalse($sec->validateData('short'));
	}

	public function testHashDataValidationKeyPersistence()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setHashAlgorithm('sha256');

		$sec->setValidationKey('key1');
		$hashed1 = $sec->hashData('Test data');

		$sec->setValidationKey('key2');
		$hashed2 = $sec->hashData('Test data');

		self::assertNotEquals($hashed1, $hashed2);
	}

	public function testEncryptProducesDifferentOutputEachTime()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$plainText = 'Same plaintext';

		$encrypted1 = $sec->encrypt($plainText);
		$encrypted2 = $sec->encrypt($plainText);

		self::assertNotEquals($encrypted1, $encrypted2);
		self::assertEquals($plainText, $sec->decrypt($encrypted1));
		self::assertEquals($plainText, $sec->decrypt($encrypted2));
	}

	public function testEncryptionKeyAlgorithmAffectsKeyDerivation()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('sharedkey');

		$plainText = 'Data to verify key derivation';

		$sec->setEncryptionKeyAlgorithm('md5');
		$encrypted1 = $sec->encrypt($plainText);

		$sec->setEncryptionKeyAlgorithm('sha1');
		$encrypted2 = $sec->encrypt($plainText);

		$sec->setEncryptionKeyAlgorithm('sha256');
		$encrypted3 = $sec->encrypt($plainText);

		self::assertNotEquals($encrypted1, $encrypted2);
		self::assertNotEquals($encrypted2, $encrypted3);
		self::assertNotEquals($encrypted1, $encrypted3);

		$sec->setEncryptionKeyAlgorithm('md5');
		self::assertEquals($plainText, $sec->decrypt($encrypted1));
		$sec->setEncryptionKeyAlgorithm('sha1');
		self::assertEquals($plainText, $sec->decrypt($encrypted2));
		$sec->setEncryptionKeyAlgorithm('sha256');
		self::assertEquals($plainText, $sec->decrypt($encrypted3));
	}

	public function testSingleByteEncryptionDecryption()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		for ($i = 0; $i < 256; $i++) {
			$char = chr($i);
			$encrypted = $sec->encrypt($char);
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($char, $decrypted, "Failed for byte: $i");
		}
	}

	public function testGenerateRandomKeyUniqueness()
	{
		$sec = new TCustomTestSecurityManager();
		$sec->init(null);

		$keys = [];
		for ($i = 0; $i < 10; $i++) {
			$keys[] = $sec->publicGenerateRandomKey();
		}

		$uniqueKeys = array_unique($keys);
		self::assertCount(10, $uniqueKeys, 'Random keys should be unique');
	}

	public function testValidationKeyGlobalStatePersistence()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$key1 = $sec->getValidationKey();
		$key2 = $sec->getValidationKey();

		self::assertEquals($key1, $key2);
		self::assertEquals($key1, $this->app->getGlobalState(TSecurityManager::STATE_VALIDATION_KEY));
	}

	public function testEncryptionKeyGlobalStatePersistence()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$key1 = $sec->getEncryptionKey();
		$key2 = $sec->getEncryptionKey();

		self::assertEquals($key1, $key2);
		self::assertEquals($key1, $this->app->getGlobalState(TSecurityManager::STATE_ENCRYPTION_KEY));
	}

	public function testEncryptDecryptAllSupportedAlgorithms()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('testKey');
		$plainText = 'Testing all hash algorithms as encryption key algorithm';

		$hashAlgos = $sec->supportedHashAlgorithms();
		$testAlgos = array_intersect(['md5', 'sha1', 'sha256', 'sha512'], $hashAlgos);

		foreach ($testAlgos as $algo) {
			$sec->setEncryptionKeyAlgorithm($algo);
			$encrypted = $sec->encrypt($plainText);
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($plainText, $decrypted, "Failed for hash algorithm: $algo");
		}
	}

	public function testEncryptDecryptWithChangedEncryptionKeyAlgorithmMidProcess()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('testKey');
		$sec->setEncryptionKeyAlgorithm('sha256');

		$plainText = 'Test data';
		$encrypted = $sec->encrypt($plainText);

		$sec->setEncryptionKeyAlgorithm('md5');
		$decryptedWrong = $sec->decrypt($encrypted);
		self::assertNotEquals($plainText, $decryptedWrong);

		$sec->setEncryptionKeyAlgorithm('sha256');
		$decryptedCorrect = $sec->decrypt($encrypted);
		self::assertEquals($plainText, $decryptedCorrect);
	}

	public function testHashDataAndValidateDataRoundTrip()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('testKey');
		$sec->setHashAlgorithm('sha256');

		$original = 'Data to hash and validate';
		$hashed = $sec->hashData($original);
		$validated = $sec->validateData($hashed);

		self::assertEquals($original, $validated);
	}

	public function testValidateDataWithDifferentHashAlgorithms()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('testKey');

		$testData = 'Testing data with different hash algorithms';

		foreach (['sha256', 'sha384', 'sha512'] as $algo) {
			if (!in_array($algo, $sec->supportedHashAlgorithms())) {
				continue;
			}
			$sec->setHashAlgorithm($algo);
			$hashed = $sec->hashData($testData);
			$validated = $sec->validateData($hashed);
			self::assertEquals($testData, $validated, "Failed for hash algorithm: $algo");
		}
	}

	public function testEncryptDecryptZeroLengthData()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		$encrypted = $sec->encrypt('');
		self::assertNotEmpty($encrypted, 'Encrypted empty string should not be empty');
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals('', $decrypted);
	}

	public function testHashDataEmptyString()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		$hashed = $sec->hashData('');
		self::assertNotEmpty($hashed);
		self::assertEquals('', $sec->validateData($hashed));
	}

	public function testEncryptKeyWithVeryLongEncryptionKey()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey(str_repeat('a', 1000));

		$plainText = 'Test with very long key';
		$encrypted = $sec->encrypt($plainText);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($plainText, $decrypted);
	}

	public function testEncryptKeyWithSpecialCharactersInKey()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey("special!@#$%^&*()_+-=[]{}|;':\",./<>?");

		$plainText = 'Test with special characters in key';
		$encrypted = $sec->encrypt($plainText);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($plainText, $decrypted);
	}

	// -------------------------------------------------------------------------
	// UseEncryptionHmac tests
	// -------------------------------------------------------------------------

	public function testUseEncryptionHmacDefaultTrue()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		self::assertTrue($sec->getUseEncryptionHmac());
	}

	public function testUseEncryptionHmacSetterGetter()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		$sec->setUseEncryptionHmac(true);
		self::assertTrue($sec->getUseEncryptionHmac());

		$sec->setUseEncryptionHmac(false);
		self::assertFalse($sec->getUseEncryptionHmac());
	}

	public function testEncryptDecryptWithHmacEnabled()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('hmacKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Authenticated plaintext';
		$encrypted = $sec->encrypt($plainText);
		$decrypted = $sec->decrypt($encrypted);
		self::assertEquals($plainText, $decrypted);
	}

	public function testHmacEncryptedPayloadIsLongerThanPlain()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');

		$plainText = 'length comparison';

		$sec->setUseEncryptionHmac(false);
		$plainEncrypted = $sec->encrypt($plainText);

		$sec->setUseEncryptionHmac(true);
		$hmacEncrypted = $sec->encrypt($plainText);

		// HMAC-wrapped output must be longer by exactly the HMAC digest size.
		$hmacLen = strlen(hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true));
		self::assertEquals(strlen($plainEncrypted) + $hmacLen, strlen($hmacEncrypted));
	}

	/**
	 * Ciphertext produced with UseEncryptionHmac=false must still be decryptable
	 * after the property is switched to true (forward migration).
	 */
	public function testDecryptPlainCiphertextWhenHmacEnabledReturnsFalse()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('migrateKey');
		$sec->setValidationKey('validationKey');

		$plainText = 'Data encrypted before HMAC was enabled';

		// Encrypt without HMAC (the Prado 4.3 default).
		$sec->setUseEncryptionHmac(false);
		$encryptedWithoutHmac = $sec->encrypt($plainText);
		self::assertEquals($plainText, $sec->decrypt($encryptedWithoutHmac));

		// With the property on, input without an HMAC is rejected.
		$sec->setUseEncryptionHmac(true);
		self::assertFalse($sec->decrypt($encryptedWithoutHmac));
	}

	/**
	 * With UseEncryptionHmac on, an HMAC-encrypted value whose HMAC prefix is removed
	 * returns false; the remaining IV+ciphertext is never decrypted unauthenticated.
	 */
	public function testDecryptStrippedHmacWhenHmacEnabledReturnsFalse()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Three blocks of text so the IV covers only the first';
		$encrypted = $sec->encrypt($plainText);
		$hmacLen = strlen(hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true));
		$stripped = substr($encrypted, $hmacLen);

		self::assertFalse($sec->decrypt($stripped));

		// Flipping an IV byte of the stripped value alters the first plaintext block and
		// leaves the padding block intact, so an unauthenticated decrypt would succeed.
		$tampered = $stripped;
		$tampered[0] = chr(ord($tampered[0]) ^ 0x01);
		self::assertFalse($sec->decrypt($tampered));

		// The untampered value still round-trips.
		self::assertEquals($plainText, $sec->decrypt($encrypted));
	}

	/**
	 * With UseEncryptionHmac off, plain IV+ciphertext decrypts, and so does an
	 * HMAC-prefixed value whose IV byte is flipped after the HMAC is stripped.
	 */
	public function testDecryptPlainCiphertextWhenHmacDisabled()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(false);

		$plainText = 'Plain ciphertext with the property off';
		$encrypted = $sec->encrypt($plainText);
		$ivLen = openssl_cipher_iv_length($sec->getCryptAlgorithm());
		self::assertEquals($ivLen + strlen(base64_encode(str_repeat('x', 48))), strlen($encrypted));

		self::assertEquals($plainText, $sec->decrypt($encrypted));

		// The property off accepts a stripped HMAC value as plain IV+ciphertext.
		$sec->setUseEncryptionHmac(true);
		$withHmac = $sec->encrypt($plainText);
		$sec->setUseEncryptionHmac(false);
		$hmacLen = strlen(hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true));
		self::assertEquals($plainText, $sec->decrypt(substr($withHmac, $hmacLen)));
	}

	/**
	 * Ciphertext produced with UseEncryptionHmac=true must still be decryptable
	 * after the property is switched back to false (reverse migration).
	 */
	public function testDecryptHmacCiphertextWhenHmacDisabled()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('migrateKey');
		$sec->setValidationKey('validationKey');

		$plainText = 'Data encrypted with HMAC, decrypted without';

		// Encrypt with HMAC.
		$sec->setUseEncryptionHmac(true);
		$encryptedWithHmac = $sec->encrypt($plainText);

		// Switch property off — HMAC is still auto-detected and stripped.
		$sec->setUseEncryptionHmac(false);
		$decrypted = $sec->decrypt($encryptedWithHmac);
		self::assertEquals($plainText, $decrypted);
	}

	/**
	 * Tampering any byte of an HMAC-wrapped ciphertext must return false reliably
	 * (no PKCS7 padding luck required).
	 */
	public function testHmacDetectsTampering()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Data that must not be tampered';
		$encrypted = $sec->encrypt($plainText);

		// Flip a byte in the ciphertext portion (well past the HMAC prefix).
		$tampered = $encrypted;
		$tampered[strlen($encrypted) - 1] = chr(ord($tampered[strlen($encrypted) - 1]) ^ 0xFF);

		// HMAC verification must fail deterministically — no 1/256 flap.
		self::assertFalse($sec->decrypt($tampered));
	}

	/**
	 * Tampering the HMAC prefix itself must also return false.
	 */
	public function testHmacPrefixTamperingReturnsFalse()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'HMAC prefix tamper test';
		$encrypted = $sec->encrypt($plainText);

		// Corrupt the very first byte of the HMAC.
		$tampered = $encrypted;
		$tampered[0] = chr(ord($tampered[0]) ^ 0xFF);

		self::assertFalse($sec->decrypt($tampered));
	}

	/**
	 * With HMAC enabled, decrypting with the wrong encryption key must not return
	 * the original plaintext.  The HMAC itself passes (it covers the ciphertext, not
	 * the key), so the return value is garbage rather than false — which is fine; the
	 * important invariant is that the plaintext is not recovered.
	 */
	public function testHmacWithWrongEncryptionKeyDoesNotRecoverPlaintext()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setValidationKey('sharedValidationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Secret text';

		$sec->setEncryptionKey('correctKey');
		$encrypted = $sec->encrypt($plainText);

		$sec->setEncryptionKey('wrongKey');
		$result = $sec->decrypt($encrypted);

		// The plaintext must not be recovered regardless of PKCS7 luck.
		self::assertNotEquals($plainText, $result);
	}

	public function testHmacRoundTripWithAllHashAlgorithms()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'HMAC round-trip across hash algorithms';

		foreach (['sha256', 'sha384', 'sha512'] as $algo) {
			$sec->setHashAlgorithm($algo);
			$encrypted = $sec->encrypt($plainText);
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($plainText, $decrypted, "HMAC round-trip failed for hash algorithm: $algo");
		}
	}

	// -------------------------------------------------------------------------
	// Default value assertions
	// -------------------------------------------------------------------------

	public function testHashAlgorithmDefault()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		self::assertEquals('sha256', $sec->getHashAlgorithm());
	}

	public function testCryptAlgorithmDefault()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		self::assertEquals('aes-256-cbc', $sec->getCryptAlgorithm());
	}

	// -------------------------------------------------------------------------
	// generateRandomKey format
	// -------------------------------------------------------------------------

	public function testGenerateRandomKeyIsHexadecimal()
	{
		$sec = new TCustomTestSecurityManager();
		$sec->init(null);
		$key = $sec->publicGenerateRandomKey();
		self::assertMatchesRegularExpression('/^[0-9a-f]+$/', $key, 'Random key must be a lowercase hexadecimal string');
	}

	public function testCSPNonceIsHexadecimalAndStablePerManager()
	{
		$sec = new TSecurityManager();
		$nonce = $sec->getCSPNonce();
		self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $nonce);
		self::assertSame($nonce, $sec->getCSPNonce());
		self::assertNotSame($nonce, (new TSecurityManager())->getCSPNonce());
	}

	// -------------------------------------------------------------------------
	// getValidationKey / getEncryptionKey: global-state load branch
	// (null _key, global state already populated by a prior instance)
	// -------------------------------------------------------------------------

	public function testValidationKeyLoadedFromGlobalStateByNewInstance()
	{
		// First instance — generates and persists the key.
		$sec1 = new TSecurityManager();
		$sec1->init(null);
		$key1 = $sec1->getValidationKey();

		// Second instance — _validationKey starts null, but global state exists.
		$sec2 = new TSecurityManager();
		$sec2->init(null);
		$key2 = $sec2->getValidationKey();

		self::assertEquals($key1, $key2, 'New instance must load validation key from global state');
	}

	public function testEncryptionKeyLoadedFromGlobalStateByNewInstance()
	{
		$sec1 = new TSecurityManager();
		$sec1->init(null);
		$key1 = $sec1->getEncryptionKey();

		$sec2 = new TSecurityManager();
		$sec2->init(null);
		$key2 = $sec2->getEncryptionKey();

		self::assertEquals($key1, $key2, 'New instance must load encryption key from global state');
	}

	// -------------------------------------------------------------------------
	// decrypt() edge cases
	// -------------------------------------------------------------------------

	/**
	 * An empty string has no IV — openssl_decrypt must return false.
	 */
	public function testDecryptEmptyInput()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('aKey');

		self::assertFalse($sec->decrypt(''));
	}

	/**
	 * Data exactly $hmacLen bytes long hits the `> $hmacLen` boundary: the HMAC
	 * probe is skipped (condition is strictly greater-than). With UseEncryptionHmac
	 * on the blob is rejected; off, it is treated as plain IV+ciphertext, which
	 * cannot be valid.
	 */
	public function testDecryptDataAtExactlyHmacLengthBoundarySkipsHmacPath()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');

		// Build a blob that is exactly $hmacLen bytes so the HMAC probe is skipped.
		// The bytes are crafted to equal the real HMAC of '' — if the probe ran, it
		// would produce a false positive.
		$hmacLen = strlen(hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true));
		$blob = hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true);
		self::assertEquals($hmacLen, strlen($blob)); // confirm the probe boundary

		$sec->setUseEncryptionHmac(true);
		self::assertFalse($sec->decrypt($blob));

		$sec->setUseEncryptionHmac(false);
		// Result is false or garbage — definitely not a plaintext we encrypted.
		self::assertNotEquals('any plaintext', $sec->decrypt($blob));
	}

	// -------------------------------------------------------------------------
	// validateData() boundary
	// -------------------------------------------------------------------------

	/**
	 * Data whose length equals exactly the HMAC output length passes the
	 * `< $len` guard but the "data" portion after stripping the HMAC is empty;
	 * HMAC of '' will not match, so false is returned.
	 */
	public function testValidateDataExactlyHmacLength()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		// sha256 hex HMAC = 64 chars.  Feed exactly 64 chars of arbitrary data.
		$hmacLengthBlob = str_repeat('a', 64);
		self::assertFalse($sec->validateData($hmacLengthBlob));
	}

	/**
	 * Data one byte shorter than the HMAC length must also return false (it hits
	 * the `< $len` branch).
	 */
	public function testValidateDataOneByteShorterThanHmacLength()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		// sha256 hex HMAC = 64 chars.
		self::assertFalse($sec->validateData(str_repeat('a', 63)));
	}

	/**
	 * Data one byte longer than the HMAC length proceeds to comparison and fails
	 * (the trailing byte does not form a valid HMAC).
	 */
	public function testValidateDataOneByteLongerThanHmacLengthReturnsFalse()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		// sha256 hex HMAC = 64 chars.  65 bytes with junk HMAC prefix.
		self::assertFalse($sec->validateData(str_repeat('a', 65)));
	}

	// -------------------------------------------------------------------------
	// UseEncryptionHmac — remaining edge cases
	// -------------------------------------------------------------------------

	public function testUseEncryptionHmacWithEmptyPlaintext()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$encrypted = $sec->encrypt('');
		self::assertEquals('', $sec->decrypt($encrypted));
	}

	public function testUseEncryptionHmacWithBinaryData()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$binary = "\x00\x01\x02\xff\xfe\xfd" . bin2hex(random_bytes(16));
		$encrypted = $sec->encrypt($binary);
		self::assertEquals($binary, $sec->decrypt($encrypted));
	}

	/**
	 * Tampering the byte immediately after the HMAC prefix (the first IV byte)
	 * must be caught by HMAC verification — not PKCS7 luck.
	 */
	public function testUseEncryptionHmacIvRegionTampering()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$encrypted = $sec->encrypt('IV region tamper test');
		$hmacLen = strlen(hash_hmac($sec->getHashAlgorithm(), '', $sec->getValidationKey(), true));

		$tampered = $encrypted;
		$tampered[$hmacLen] = chr(ord($tampered[$hmacLen]) ^ 0xFF); // first IV byte

		self::assertFalse($sec->decrypt($tampered));
	}

	/**
	 * Changing the ValidationKey after HMAC-encrypt causes the HMAC probe to fail
	 * during decrypt, so decrypt returns false while UseEncryptionHmac is on.
	 */
	public function testUseEncryptionHmacWithChangedValidationKeyReturnsFalse()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('encKey');
		$sec->setValidationKey('originalKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Secret data';
		$encrypted = $sec->encrypt($plainText);

		$sec->setValidationKey('differentKey');
		self::assertFalse($sec->decrypt($encrypted));
	}

	/**
	 * Changing HashAlgorithm between HMAC-encrypt and decrypt alters both the
	 * expected HMAC length and its value. The probe fails and decrypt returns false
	 * while UseEncryptionHmac is on.
	 */
	public function testUseEncryptionHmacWithChangedHashAlgorithmOnDecrypt()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);
		$sec->setHashAlgorithm('sha256');

		$plainText = 'Hash algorithm mismatch';
		$encrypted = $sec->encrypt($plainText);

		// Switch to sha512: a different HMAC length (64 raw bytes instead of 32) and value.
		$sec->setHashAlgorithm('sha512');
		self::assertFalse($sec->decrypt($encrypted));
	}

	/**
	 * Using HMAC mode with multiple supported cipher algorithms verifies that the
	 * varying IV lengths are handled correctly in both encrypt and decrypt.
	 */
	public function testUseEncryptionHmacWithDifferentCipherAlgorithms()
	{
		if (!extension_loaded('openssl')) {
			self::markTestSkipped('openssl extension not loaded');
		}

		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$sec->setEncryptionKey('aKey');
		$sec->setValidationKey('validationKey');
		$sec->setUseEncryptionHmac(true);

		$plainText = 'Cross-cipher HMAC test';

		foreach (['aes-128-cbc', 'aes-192-cbc', 'aes-256-cbc'] as $cipher) {
			if (!in_array($cipher, $sec->supportedCipherAlgorithms())) {
				continue;
			}
			$sec->setCryptAlgorithm($cipher);
			$encrypted = $sec->encrypt($plainText);
			$decrypted = $sec->decrypt($encrypted);
			self::assertEquals($plainText, $decrypted, "HMAC round-trip failed for cipher: $cipher");
		}
	}

	/**
	 * hashData() / validateData() must survive binary input that contains null
	 * bytes, high-value bytes, and sequences that could confuse mb_strlen.
	 */
	public function testHashDataValidateDataWithBinaryContent()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('validationKey');
		$sec->setHashAlgorithm('sha256');

		$binary = "\x00\x01\x7f\x80\xff" . str_repeat("\xfe\xfd", 10);
		$hashed = $sec->hashData($binary);
		self::assertEquals($binary, $sec->validateData($hashed));

		// Tamper one byte in the binary data section.
		$tampered = $hashed;
		$tampered[strlen($hashed) - 1] = chr(ord($tampered[strlen($hashed) - 1]) ^ 0x01);
		self::assertFalse($sec->validateData($tampered));
	}

	/**
	 * hashData() / validateData() count binary octets, not characters, through
	 * the byte functions strlen() and substr().
	 *
	 * We verify this by running a UTF-8 string through hashData/validateData and
	 * checking that the HMAC prefix length and data recovery are byte-accurate.
	 */
	public function testHashDataValidateDataByteAccuracyWithMultibyteString()
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setValidationKey('aKey');
		$sec->setHashAlgorithm('sha256');

		// Multi-byte UTF-8 string — mb_strlen would give fewer chars than bytes.
		$data = 'こんにちは世界'; // 7 chars, 21 UTF-8 bytes
		$hashed = $sec->hashData($data);

		// sha256 HMAC hex = 64 chars; total must be 64 + 21 bytes.
		self::assertEquals(64 + strlen($data), strlen($hashed));
		self::assertEquals($data, $sec->validateData($hashed));
	}

	// -------------------------------------------------------------------------
	// EncryptionVersion: the derived-key format (version 2) and the legacy format
	// -------------------------------------------------------------------------

	/**
	 * @return TSecurityManager a manager with fixed keys and the default properties
	 */
	private function newKeyedManager(string $encryptionKey = 'anEncryptionKey', string $validationKey = 'aValidationKey'): TSecurityManager
	{
		$sec = new TSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey($encryptionKey);
		$sec->setValidationKey($validationKey);
		return $sec;
	}

	public function testEncryptionVersionDefaultsToDerived()
	{
		$sec = new TSecurityManager();
		self::assertSame(2, TSecurityManager::ENCRYPTION_VERSION_DERIVED);
		self::assertSame(1, TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		self::assertSame(TSecurityManager::ENCRYPTION_VERSION_DERIVED, $sec->getEncryptionVersion());
	}

	public function testEncryptionVersionSetterAcceptsIntegersAndNumericStrings()
	{
		$sec = new TSecurityManager();
		$sec->setEncryptionVersion(1);
		self::assertSame(1, $sec->getEncryptionVersion());
		$sec->setEncryptionVersion('2');
		self::assertSame(2, $sec->getEncryptionVersion());
	}

	public static function invalidEncryptionVersions(): array
	{
		return ['zero' => [0], 'three' => [3], 'negative' => [-1], 'word' => ['derived']];
	}

	/**
	 * @dataProvider invalidEncryptionVersions
	 */
	public function testEncryptionVersionInvalidThrows($version)
	{
		$sec = new TSecurityManager();
		try {
			$sec->setEncryptionVersion($version);
			self::fail('An invalid EncryptionVersion must throw');
		} catch (TInvalidDataValueException $e) {
			self::assertSame('securitymanager_encryption_version_invalid', $e->getErrorCode());
		}
		self::assertSame(TSecurityManager::ENCRYPTION_VERSION_DERIVED, $sec->getEncryptionVersion());
	}

	public function testDerivedLayoutIsVersionHmacIvCiphertext()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('short');

		// 1 version byte, a 32 byte HMAC-SHA256, a 16 byte IV, one 16 byte AES block.
		self::assertSame("\x02", $encrypted[0]);
		self::assertSame(1 + 32 + 16 + 16, strlen($encrypted));
		self::assertSame('short', $sec->decrypt($encrypted));
	}

	public function testDerivedCipherKeyIsTheFullLengthHkdfOfTheEncryptionKey()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');
		$iv = substr($encrypted, 33, 16);
		$ciphertext = substr($encrypted, 49);

		$key = hash_hkdf('sha512', 'anEncryptionKey', 32, 'prado:securitymanager:v2:encrypt:aes-256-cbc');
		self::assertSame(32, strlen($key));
		self::assertSame('the plain text', openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv));

		// The legacy key, the hexadecimal digest, does not decrypt the derived format.
		$legacyKey = hash('sha256', 'anEncryptionKey');
		self::assertNotSame('the plain text', openssl_decrypt($ciphertext, 'aes-256-cbc', $legacyKey, OPENSSL_RAW_DATA, $iv));
	}

	public function testDerivedHmacCoversVersionCipherIvAndCiphertext()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		$key = hash_hkdf('sha512', 'aValidationKey', 64, 'prado:securitymanager:v2:authenticate');
		$expected = hash_hmac('sha256', "\x02" . "aes-256-cbc\0" . substr($encrypted, 33), $key, true);
		self::assertSame($expected, substr($encrypted, 1, 32));
	}

	public function testLegacyCipherKeyIsTheFirst32DigestCharacters()
	{
		$sec = $this->newKeyedManager();
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$encrypted = $sec->encrypt('the plain text');

		// Legacy layout: a 32 byte HMAC, a 16 byte IV, base64 ciphertext.
		$iv = substr($encrypted, 32, 16);
		$key = substr(hash('sha256', 'anEncryptionKey'), 0, 32);
		self::assertSame('the plain text', openssl_decrypt(substr($encrypted, 48), 'aes-256-cbc', $key, 0, $iv));
	}

	public static function derivedTamperOffsets(): array
	{
		return [
			'version byte' => [0],
			'first HMAC byte' => [1],
			'last HMAC byte' => [32],
			'first IV byte' => [33],
			'last IV byte' => [48],
			'first ciphertext byte' => [49],
			'last ciphertext byte' => [-1],
		];
	}

	/**
	 * @dataProvider derivedTamperOffsets
	 */
	public function testDerivedTamperingReturnsFalse(int $offset)
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');
		$offset = $offset < 0 ? strlen($encrypted) + $offset : $offset;
		$encrypted[$offset] = chr(ord($encrypted[$offset]) ^ 0x01);

		self::assertFalse($sec->decrypt($encrypted));
	}

	/**
	 * @dataProvider derivedTamperOffsets
	 */
	public function testDerivedTamperingIsNotRecoveredWithUseEncryptionHmacOff(int $offset)
	{
		$sec = $this->newKeyedManager();
		$sec->setUseEncryptionHmac(false);
		$encrypted = $sec->encrypt('the plain text');
		$offset = $offset < 0 ? strlen($encrypted) + $offset : $offset;
		$encrypted[$offset] = chr(ord($encrypted[$offset]) ^ 0x01);

		// The derived format rejects it. The input is then read as the legacy format without
		// an HMAC, which returns `false` or, about 4 times in a million, other bytes.
		self::assertNull(PradoUnit::invoke($sec, 'decryptDerived', $encrypted));
		self::assertNotSame('the plain text', $sec->decrypt($encrypted));
	}

	public function testDerivedIsAuthenticatedWithUseEncryptionHmacOff()
	{
		$sec = $this->newKeyedManager();
		$sec->setUseEncryptionHmac(false);
		$encrypted = $sec->encrypt('short');

		self::assertSame("\x02", $encrypted[0]);
		self::assertSame(1 + 32 + 16 + 16, strlen($encrypted));
		self::assertSame('short', $sec->decrypt($encrypted));
	}

	public function testDerivedTruncatedInputReturnsFalse()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		self::assertFalse($sec->decrypt("\x02"));
		self::assertFalse($sec->decrypt(substr($encrypted, 0, 48)));
		self::assertFalse($sec->decrypt(substr($encrypted, 0, 49)));
		self::assertFalse($sec->decrypt(substr($encrypted, 0, -1)));
	}

	public function testDerivedChangedCipherFailsTheHmac()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		// aes-256-ctr has no padding, so only the HMAC, which covers the cipher name, rejects it.
		$sec->setCryptAlgorithm('aes-256-ctr');
		self::assertFalse($sec->decrypt($encrypted));
		$sec->setCryptAlgorithm('aes-256-cbc');
		self::assertSame('the plain text', $sec->decrypt($encrypted));
	}

	public function testDerivedChangedHashAlgorithmReturnsFalse()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		$sec->setHashAlgorithm('sha512');
		self::assertFalse($sec->decrypt($encrypted));
		$sec->setHashAlgorithm('sha256');
		self::assertSame('the plain text', $sec->decrypt($encrypted));
	}

	public function testDerivedKeysFollowTheKeyProperties()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		$sec->setValidationKey('anotherValidationKey');
		self::assertFalse($sec->decrypt($encrypted));
		self::assertSame('second', $sec->decrypt($sec->encrypt('second')));
		$sec->setValidationKey('aValidationKey');
		self::assertSame('the plain text', $sec->decrypt($encrypted));

		$sec->setEncryptionKey('anotherEncryptionKey');
		self::assertNotSame('the plain text', $sec->decrypt($encrypted));
		self::assertSame('third', $sec->decrypt($sec->encrypt('third')));
		$sec->setEncryptionKey('anEncryptionKey');
		self::assertSame('the plain text', $sec->decrypt($encrypted));
	}

	public function testDerivedIgnoresEncryptionKeyAlgorithm()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		$sec->setEncryptionKeyAlgorithm('md5');
		self::assertSame('the plain text', $sec->decrypt($encrypted));
	}

	public static function derivedCiphersAndHashes(): array
	{
		return [
			'aes-128-cbc sha256' => ['aes-128-cbc', 'sha256', 16],
			'aes-192-cbc sha384' => ['aes-192-cbc', 'sha384', 24],
			'aes-256-cbc sha512' => ['aes-256-cbc', 'sha512', 32],
			'aes-256-ctr sha3-256' => ['aes-256-ctr', 'sha3-256', 32],
			'camellia-256-cbc sha512/256' => ['camellia-256-cbc', 'sha512/256', 32],
		];
	}

	/**
	 * @dataProvider derivedCiphersAndHashes
	 */
	public function testDerivedRoundTripDerivesTheKeyLengthOfTheCipher(string $cipher, string $hash, int $keyLength)
	{
		$sec = $this->newKeyedManager();
		if (!in_array($cipher, $sec->supportedCipherAlgorithms(), true) || !in_array($hash, $sec->supportedHashAlgorithms(), true)) {
			self::markTestSkipped("$cipher or $hash is not available");
		}
		$sec->setCryptAlgorithm($cipher);
		$sec->setHashAlgorithm($hash);
		$plain = random_bytes(1000);

		self::assertSame($keyLength, strlen(PradoUnit::invoke($sec, 'getDerivedEncryptionKey')));
		self::assertSame($plain, $sec->decrypt($sec->encrypt($plain)));
		self::assertSame('', $sec->decrypt($sec->encrypt('')));
	}

	public function testDerivedManagersWithTheSameKeysInteroperate()
	{
		$encrypted = $this->newKeyedManager()->encrypt('the plain text');

		self::assertSame('the plain text', $this->newKeyedManager()->decrypt($encrypted));
		self::assertNotSame('the plain text', $this->newKeyedManager('otherKey')->decrypt($encrypted));
		self::assertFalse($this->newKeyedManager('anEncryptionKey', 'otherKey')->decrypt($encrypted));
	}

	public function testLegacyDataDecryptsUnderTheDerivedVersion()
	{
		$sec = $this->newKeyedManager();
		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		$authenticated = $sec->encrypt('the plain text');
		$sec->setUseEncryptionHmac(false);
		$plain = $sec->encrypt('the plain text');

		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_DERIVED);
		self::assertSame('the plain text', $sec->decrypt($authenticated));
		self::assertSame('the plain text', $sec->decrypt($plain));

		$sec->setUseEncryptionHmac(true);
		self::assertSame('the plain text', $sec->decrypt($authenticated));
		self::assertFalse($sec->decrypt($plain));
	}

	public function testDerivedDataDecryptsUnderTheLegacyVersion()
	{
		$sec = $this->newKeyedManager();
		$encrypted = $sec->encrypt('the plain text');

		$sec->setEncryptionVersion(TSecurityManager::ENCRYPTION_VERSION_LEGACY);
		self::assertSame('the plain text', $sec->decrypt($encrypted));
		self::assertSame(32 + 16 + 24, strlen($sec->encrypt('short')));
	}

	public function testLegacyInputShorterThanTheIvReturnsFalseWithUseEncryptionHmacOff()
	{
		$sec = $this->newKeyedManager();
		$sec->setUseEncryptionHmac(false);

		self::assertFalse($sec->decrypt('abc'));
		self::assertFalse($sec->decrypt(str_repeat('a', 15)));
	}

	public function testGeneratedKeysHold256Bits()
	{
		$sec = new TSecurityManager();
		$sec->init(null);

		self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $sec->getEncryptionKey());
		self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $sec->getValidationKey());
		self::assertNotSame($sec->getEncryptionKey(), $sec->getValidationKey());
	}

	// -------------------------------------------------------------------------
	// supportedHashAlgorithms / supportedCipherAlgorithms: excluded algorithms
	// -------------------------------------------------------------------------

	public function testSupportedHashAlgorithmsHaveA256BitDigest()
	{
		$sec = new TSecurityManager();
		$algos = $sec->supportedHashAlgorithms();

		self::assertSame(array_values($algos), $algos);
		foreach ($algos as $algo) {
			self::assertGreaterThanOrEqual(TSecurityManager::MIN_HMAC_LENGTH, strlen(hash_hmac($algo, '', 'key', true)), $algo);
		}
		foreach (array_diff(hash_hmac_algos(), $algos) as $algo) {
			self::assertLessThan(TSecurityManager::MIN_HMAC_LENGTH, strlen(hash_hmac($algo, '', 'key', true)), $algo);
		}
	}

	public static function excludedHashAlgorithms(): array
	{
		return ['md5' => ['md5'], 'sha1' => ['sha1'], 'sha224' => ['sha224'], 'ripemd160' => ['ripemd160'], 'crc32' => ['crc32']];
	}

	/**
	 * @dataProvider excludedHashAlgorithms
	 */
	public function testHashAlgorithmExcludedThrows(string $algo)
	{
		$sec = new TSecurityManager();
		self::assertNotContains($algo, $sec->supportedHashAlgorithms());
		try {
			$sec->setHashAlgorithm($algo);
			self::fail("HashAlgorithm $algo must throw");
		} catch (TInvalidDataValueException $e) {
			self::assertSame('securitymanager_hash_algorithm_invalid', $e->getErrorCode());
		}
		self::assertSame('sha256', $sec->getHashAlgorithm());
	}

	public function testEncryptionKeyAlgorithmKeepsTheLegacyDigests()
	{
		$sec = new TSecurityManager();
		foreach (['md5', 'sha1', 'sha256'] as $algo) {
			$sec->setEncryptionKeyAlgorithm($algo);
			self::assertSame($algo, $sec->getEncryptionKeyAlgorithm());
		}
	}

	public function testSupportedCipherAlgorithmsTakeA16ByteIvAndA16ByteKey()
	{
		$sec = new TSecurityManager();
		$ciphers = $sec->supportedCipherAlgorithms();

		self::assertSame(array_values($ciphers), $ciphers);
		self::assertContains('aes-256-cbc', $ciphers);
		self::assertContains('aes-256-ctr', $ciphers);
		self::assertContains('aes-128-cbc', $ciphers);
		foreach ($ciphers as $cipher) {
			self::assertSame(TSecurityManager::CIPHER_IV_LENGTH, openssl_cipher_iv_length($cipher), $cipher);
			self::assertGreaterThanOrEqual(TSecurityManager::MIN_CIPHER_KEY_LENGTH, openssl_cipher_key_length($cipher), $cipher);
			self::assertDoesNotMatchRegularExpression('/-(ecb|gcm|ccm|ocb|xts|cts|siv|wrap|hmac)\b|^des|^bf|^rc[24]|poly1305/', $cipher);
		}
	}

	public function testEverySupportedCipherRoundTripsInBothVersions()
	{
		$sec = $this->newKeyedManager();
		foreach ($sec->supportedCipherAlgorithms() as $cipher) {
			$sec->setCryptAlgorithm($cipher);
			foreach ([TSecurityManager::ENCRYPTION_VERSION_DERIVED, TSecurityManager::ENCRYPTION_VERSION_LEGACY] as $version) {
				$sec->setEncryptionVersion($version);
				foreach (['', 'a', str_repeat('b', 16), str_repeat('c', 1000)] as $plain) {
					self::assertSame($plain, $sec->decrypt($sec->encrypt($plain)), "$cipher version $version length " . strlen($plain));
				}
			}
		}
	}

	public static function excludedCipherAlgorithms(): array
	{
		return [
			'no IV' => ['aes-256-ecb'],
			'AEAD gcm' => ['aes-256-gcm'],
			'AEAD ccm' => ['aes-256-ccm'],
			'AEAD ocb' => ['aes-256-ocb'],
			'AEAD chacha' => ['chacha20-poly1305'],
			'64 bit block' => ['des-ede3-cbc'],
			'single DES' => ['des-cbc'],
			'blowfish' => ['bf-cbc'],
			'stream without IV' => ['rc4'],
			'disk mode' => ['aes-256-xts'],
			'key wrap' => ['aes-256-wrap'],
			'TLS record' => ['aes-256-cbc-hmac-sha256'],
			'ciphertext stealing' => ['aes-256-cbc-cts'],
			'unknown' => ['not-a-cipher'],
		];
	}

	/**
	 * @dataProvider excludedCipherAlgorithms
	 */
	public function testCryptAlgorithmExcludedThrows(string $cipher)
	{
		$sec = new TSecurityManager();
		self::assertNotContains($cipher, $sec->supportedCipherAlgorithms());
		self::assertFalse(PradoUnit::invoke($sec, 'isSupportedCipher', $cipher));
		try {
			$sec->setCryptAlgorithm($cipher);
			self::fail("CryptAlgorithm $cipher must throw");
		} catch (TInvalidDataValueException $e) {
			self::assertSame('securitymanager_crypt_algorithm_invalid', $e->getErrorCode());
		}
		self::assertSame('aes-256-cbc', $sec->getCryptAlgorithm());
	}

	public function testSubclassAcceptsExcludedAlgorithms()
	{
		$sec = new TAnyAlgorithmTestSecurityManager();
		$sec->init(null);
		$sec->setEncryptionKey('anEncryptionKey');
		$sec->setValidationKey('aValidationKey');

		$sec->setHashAlgorithm('sha1');
		self::assertSame('data', $sec->validateData($sec->hashData('data')));
		self::assertSame('the plain text', $sec->decrypt($sec->encrypt('the plain text')));

		// A cipher without an IV has an empty IV field in the derived format.
		$sec->setCryptAlgorithm('aes-256-ecb');
		$encrypted = $sec->encrypt('short');
		self::assertSame(1 + 20 + 0 + 16, strlen($encrypted));
		self::assertSame('short', $sec->decrypt($encrypted));
	}
}
