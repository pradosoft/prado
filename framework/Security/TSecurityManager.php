<?php

/**
 * TSecurityManager class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author LANDWEHR Computer und Software GmbH <programmierung@landwehr-software.de>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TNotSupportedException;
use Prado\TPropertyValue;

/**
 * TSecurityManager class
 *
 * TSecurityManager provides private keys, hashing and encryption
 * functionalities that may be used by other PRADO components,
 * such as viewstate persister, cookies.
 *
 * TSecurityManager is mainly used to protect data from being tampered
 * and viewed. It can generate HMAC and encrypt the data.
 * The private key used to generate HMAC is set by {@see setValidationKey ValidationKey}.
 * The key used to encrypt data is specified by {@see setEncryptionKey EncryptionKey}.
 * If the above keys are not explicitly set, random keys will be generated
 * and used.
 *
 * To prefix data with an HMAC, call {@see hashData()}.
 * To validate if data is tampered, call {@see validateData()}, which will
 * return the real data if it is not tampered.
 * The algorithm used to generated HMAC is specified by {@see setHashAlgorithm HashAlgorithm}.
 *
 * To encrypt and decrypt data, call {@see encrypt()} and {@see decrypt()}
 * respectively. The encryption algorithm can be set by {@see setCryptAlgorithm CryptAlgorithm}.
 * {@see setEncryptionVersion EncryptionVersion} selects the format {@see encrypt()} writes;
 * {@see decrypt()} reads both formats.
 *
 * EncryptionVersion `1` (the default) is the format of Prado 4.3. Its cipher key is the
 * hexadecimal digest of EncryptionKey, of which OpenSSL reads the first 32 characters, so
 * the key holds 128 bits. {@see setEncryptionKeyAlgorithm EncryptionKeyAlgorithm} sets the
 * digest and defaults to `md5` for backward compatibility.
 *
 * EncryptionVersion `2` is the default format of Prado 4.4. It derives the cipher key and
 * the HMAC key with HKDF from EncryptionKey and ValidationKey. The cipher key has the full
 * key length of CryptAlgorithm, 256 bits for `aes-256-cbc`, and every ciphertext carries an
 * HMAC. A derived key is as strong as the key property it comes from. A generated key holds
 * 256 bits; a configured key matches that with 64 random hexadecimal characters. Set `2`
 * once every node that reads the data runs 4.3.3 or later. On PHP 8.1, version `2` takes
 * an AES, ARIA or Camellia cipher in the CBC, CFB, CTR, OFB or ECB mode; PHP 8.2 takes
 * every cipher.
 *
 * {@see setUseEncryptionHmac UseEncryptionHmac} (default `false`) authenticates the
 * version `1` format: {@see encrypt()} prepends a raw HMAC (keyed on
 * {@see getValidationKey ValidationKey} with {@see getHashAlgorithm HashAlgorithm}) over
 * the IV+ciphertext block. {@see decrypt()} always attempts HMAC verification first
 * regardless of the property value, so data encrypted in either mode can be decrypted
 * transparently after the property changes — making migration in both directions seamless.
 * When HMAC is present and valid, ciphertext tampering is detected reliably and `false`
 * is returned deterministically instead of relying on PKCS7 padding luck.
 *
 * Note, to use encryption, the PHP OpenSSL extension must be loaded. This was introduced in
 * Prado4, older versions used the deprecated mcrypt extension with rijndael-256 cipher as
 * default, which does not have an equivalent in OpenSSL. Developers should keep that in mind
 * when migrating from Prado3 to Prado4.
 *
 * XML configuration style:
 * ```xml
 * <modules>
 *   <module id="security" class="Prado\Security\TSecurityManager"
 *       ValidationKey="your-secret-validation-key"
 *       EncryptionKey="your-secret-encryption-key"
 *       HashAlgorithm="sha256"
 *       CryptAlgorithm="aes-256-cbc"
 *       EncryptionVersion="2"
 *       UseEncryptionHmac="true" />
 * </modules>
 * ```
 *
 * PHP configuration style:
 * ```php
 * return [
 *     'modules' => [
 *         'security' => [
 *             'class' => 'Prado\Security\TSecurityManager',
 *             'properties' => [
 *                 'ValidationKey' => 'your-secret-validation-key',
 *                 'EncryptionKey' => 'your-secret-encryption-key',
 *                 'HashAlgorithm' => 'sha256',
 *                 'CryptAlgorithm' => 'aes-256-cbc',
 *                 'EncryptionVersion' => '2',
 *                 'UseEncryptionHmac' => 'true',
 *             ],
 *         ],
 *     ],
 * ];
 * ```
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author LANDWEHR Computer und Software GmbH <programmierung@landwehr-software.de>
 * @since 3.0
 */
class TSecurityManager extends \Prado\TModule
{
	public const STATE_VALIDATION_KEY = 'prado:securitymanager:validationkey';
	public const STATE_ENCRYPTION_KEY = 'prado:securitymanager:encryptionkey';

	/**
	 * The Prado 4.3 encryption format: the cipher key is a hexadecimal digest of EncryptionKey.
	 * @since 4.3.3
	 */
	public const ENCRYPTION_VERSION_LEGACY = 1;

	/**
	 * The encryption format with HKDF derived keys and a mandatory HMAC, the default of Prado 4.4.
	 * @since 4.3.3
	 */
	public const ENCRYPTION_VERSION_DERIVED = 2;

	/**
	 * The hash algorithm of the HKDF that derives the {@see ENCRYPTION_VERSION_DERIVED} keys.
	 * @since 4.3.3
	 */
	public const KEY_DERIVATION_ALGORITHM = 'sha512';

	private $_validationKey;
	private $_encryptionKey;
	private $_hashAlgorithm = 'sha256';
	private $_cryptAlgorithm = 'aes-256-cbc';
	private $_encryptionKeyAlgorithm = 'md5';
	private $_useEncryptionHmac = false;	// @todo v4.4 change to true.

	/**
	 * @var int the format {@see encrypt()} writes
	 */
	private int $_encryptionVersion = self::ENCRYPTION_VERSION_LEGACY;

	/**
	 * @var array<string, string> the HKDF derived keys, indexed by their info string
	 */
	private array $_derivedKeys = [];
	private $_mbstring;

	/**
	 * Initializes the module.
	 * The security module is registered with the application.
	 * @param \Prado\Xml\TXmlElement $config initial module configuration
	 */
	public function init($config)
	{
		$this->_mbstring = extension_loaded('mbstring');
		$this->getApplication()->setSecurityManager($this);
		parent::init($config);
	}

	/**
	 * Generates a random key from the system source of randomness.
	 * @throws \Exception if the system has no source of randomness; from PHP 8.2 this is
	 *   `\Random\RandomException`.
	 * @return string 64 hexadecimal characters, which hold 256 bits
	 */
	protected function generateRandomKey()
	{
		return bin2hex(random_bytes(32));
	}

	/**
	 * @return string the private key used to generate HMAC.
	 * If the key is not explicitly set, a random one is generated and returned.
	 */
	public function getValidationKey()
	{
		if (null === $this->_validationKey) {
			if (null === ($this->_validationKey = $this->getApplication()->getGlobalState(self::STATE_VALIDATION_KEY))) {
				$this->_validationKey = $this->generateRandomKey();
				$this->getApplication()->setGlobalState(self::STATE_VALIDATION_KEY, $this->_validationKey, null, true);
			}
		}
		return $this->_validationKey;
	}

	/**
	 * @param string $value the key used to generate HMAC
	 * @throws TInvalidDataValueException if the key is empty
	 */
	public function setValidationKey($value)
	{
		if ('' === $value) {
			throw new TInvalidDataValueException('securitymanager_validationkey_invalid');
		}

		$this->_validationKey = $value;
		$this->_derivedKeys = [];
	}

	/**
	 * @return string the private key used to encrypt/decrypt data.
	 * If the key is not explicitly set, a random one is generated and returned.
	 */
	public function getEncryptionKey()
	{
		if (null === $this->_encryptionKey) {
			$application = $this->getApplication();
			if (null === ($this->_encryptionKey = $application->getGlobalState(self::STATE_ENCRYPTION_KEY))) {
				$this->_encryptionKey = $this->generateRandomKey();
				$application->setGlobalState(self::STATE_ENCRYPTION_KEY, $this->_encryptionKey, null, true);
			}
		}
		return $this->_encryptionKey;
	}

	/**
	 * @param string $value the key used to encrypt/decrypt data.
	 * @throws TInvalidDataValueException if the key is empty
	 */
	public function setEncryptionKey($value)
	{
		if ('' === $value) {
			throw new TInvalidDataValueException('securitymanager_encryptionkey_invalid');
		}

		$this->_encryptionKey = $value;
		$this->_derivedKeys = [];
	}

	/**
	 * @return string Hashing algorithm used to generate HMAC. Defaults to 'sha256'.
	 */
	public function getHashAlgorithm()
	{
		return $this->_hashAlgorithm;
	}

	/**
	 * This method accepts all hash algorithms returned by {@see supportedHashAlgorithms()}.
	 * @param string $value Hashing algorithm used to generate HMAC.
	 * @throws TInvalidDataValueException If the hash algorithm is not supported.
	 */
	public function setHashAlgorithm($value)
	{
		$value = TPropertyValue::ensureString($value);
		if (!in_array($value, $this->supportedHashAlgorithms())) {
			throw new TInvalidDataValueException('securitymanager_hash_algorithm_invalid');
		}
		$this->_hashAlgorithm = $value;
	}

	/**
	 * @return string Hashing algorithm used to hash {@see getEncryptionKey} during {@see encrypt()} and {@see decrypt()}
	 *   of the {@see ENCRYPTION_VERSION_LEGACY} format. Defaults to 'md5'.
	 * @since 4.3.3
	 */
	public function getEncryptionKeyAlgorithm()
	{
		return $this->_encryptionKeyAlgorithm;
	}

	/**
	 * This method accepts all hash algorithms returned by {@see supportedHashAlgorithms()}.
	 * @param string $value Hashing algorithm used to hash {@see getEncryptionKey} during {@see encrypt()} and {@see decrypt()}
	 *   of the {@see ENCRYPTION_VERSION_LEGACY} format.
	 * @throws TInvalidDataValueException if the hash algorithm is not supported.
	 * @since 4.3.3
	 */
	public function setEncryptionKeyAlgorithm($value)
	{
		$value = TPropertyValue::ensureString($value);
		if (!in_array($value, $this->supportedHashAlgorithms())) {
			throw new TInvalidDataValueException('securitymanager_hash_algorithm_invalid');
		}
		$this->_encryptionKeyAlgorithm = $value;
	}

	/**
	 * @return bool Whether {@see encrypt()} prepends an HMAC over the IV+ciphertext block
	 * of the {@see ENCRYPTION_VERSION_LEGACY} format. When `true`, {@see decrypt()} detects
	 * ciphertext tampering reliably and returns `false` deterministically rather than relying
	 * on PKCS7 padding luck. Defaults to `false`. The {@see ENCRYPTION_VERSION_DERIVED} format
	 * carries an HMAC with either value.
	 * @since 4.3.3
	 */
	public function getUseEncryptionHmac(): bool
	{
		return $this->_useEncryptionHmac;
	}

	/**
	 * Controls whether {@see encrypt()} authenticates {@see ENCRYPTION_VERSION_LEGACY} output with an HMAC.
	 *
	 * When set to `true`, {@see encrypt()} prepends a raw HMAC (keyed on
	 * {@see getValidationKey ValidationKey} using {@see getHashAlgorithm HashAlgorithm})
	 * over the concatenated IV and ciphertext. The resulting layout is:
	 * `[HMAC (raw, N bytes)][IV (raw, iv_len bytes)][ciphertext (base64)]`.
	 *
	 * {@see decrypt()} always attempts HMAC verification first regardless of this setting,
	 * so ciphertext produced in either mode is decryptable after the property changes —
	 * enabling seamless migration in both directions.
	 *
	 * @param bool $value `true` to enable authenticated encryption.
	 * @since 4.3.3
	 */
	public function setUseEncryptionHmac($value): void
	{
		$this->_useEncryptionHmac = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return string the algorithm used to encrypt/decrypt data. Defaults to the string 'aes-256-cbc'.
	 */
	public function getCryptAlgorithm()
	{
		return $this->_cryptAlgorithm;
	}

	/**
	 * Sets the crypt algorithm (also known as cipher or cypher) that will be used for {@see encrypt} and {@see decrypt}.
	 * @param string $value either a string containing the cipher name.
	 */
	public function setCryptAlgorithm($value)
	{
		$value = TPropertyValue::ensureString($value);
		if (!in_array($value, $this->supportedCipherAlgorithms())) {
			throw new TInvalidDataValueException('securitymanager_crypt_algorithm_invalid');
		}
		$this->_cryptAlgorithm = $value;
	}

	/**
	 * @return int the format {@see encrypt()} writes, {@see ENCRYPTION_VERSION_LEGACY} (the
	 *   default) or {@see ENCRYPTION_VERSION_DERIVED}.
	 * @since 4.3.3
	 */
	public function getEncryptionVersion(): int
	{
		return $this->_encryptionVersion;
	}

	/**
	 * Sets the format {@see encrypt()} writes. {@see decrypt()} reads both formats with
	 * either value.
	 *
	 * | Value | Cipher key | Authentication |
	 * |---|---|---|
	 * | `1` {@see ENCRYPTION_VERSION_LEGACY} | digest of EncryptionKey, 128 bits | {@see setUseEncryptionHmac UseEncryptionHmac} |
	 * | `2` {@see ENCRYPTION_VERSION_DERIVED} | HKDF of EncryptionKey, full cipher key length | always |
	 *
	 * Prado 4.3.2 and earlier read only version `1`. Prado 4.4 writes version `2` by default.
	 * @param int|string $value the format version, `1` or `2`.
	 * @throws TInvalidDataValueException if the version is not `1` or `2`.
	 * @since 4.3.3
	 */
	public function setEncryptionVersion($value): void
	{
		$value = TPropertyValue::ensureInteger($value);
		if ($value !== self::ENCRYPTION_VERSION_LEGACY && $value !== self::ENCRYPTION_VERSION_DERIVED) {
			throw new TInvalidDataValueException('securitymanager_encryption_version_invalid');
		}
		$this->_encryptionVersion = $value;
	}

	/**
	 * Encrypts data with {@see getEncryptionKey EncryptionKey} in the format of
	 * {@see getEncryptionVersion EncryptionVersion}.
	 * @param string $data data to be encrypted.
	 * @throws TNotSupportedException if PHP OpenSSL extension is not loaded
	 * @return string the encrypted data, a binary string
	 */
	public function encrypt($data)
	{
		if (!extension_loaded('openssl')) {
			throw new TNotSupportedException('securitymanager_openssl_required');
		}
		if ($this->getEncryptionVersion() === self::ENCRYPTION_VERSION_DERIVED) {
			return $this->encryptDerived($data);
		}
		return $this->encryptLegacy($data);
	}

	/**
	 * Decrypts data with {@see getEncryptionKey EncryptionKey}. The data is read in the
	 * {@see ENCRYPTION_VERSION_DERIVED} format when its version byte and HMAC are valid, and
	 * in the {@see ENCRYPTION_VERSION_LEGACY} format otherwise.
	 * @param string $data data to be decrypted.
	 * @throws TNotSupportedException if PHP OpenSSL extension is not loaded
	 * @return false|string the decrypted data, or `false` on failure
	 */
	public function decrypt($data)
	{
		if (!extension_loaded('openssl')) {
			throw new TNotSupportedException('securitymanager_openssl_required');
		}
		return $this->decryptDerived($data) ?? $this->decryptLegacy($data);
	}

	/**
	 * Encrypts data in the {@see ENCRYPTION_VERSION_DERIVED} format.
	 *
	 * Layout, all raw bytes: `[version 0x02][HMAC][IV][ciphertext]`. The cipher key and the
	 * HMAC key come from {@see deriveKey()}. The HMAC uses {@see getHashAlgorithm
	 * HashAlgorithm} and covers the version byte, the cipher name, the IV and the ciphertext.
	 * @param string $data data to be encrypted.
	 * @return string the encrypted data
	 * @since 4.3.3
	 */
	protected function encryptDerived($data)
	{
		$cryptAlgorithm = $this->getCryptAlgorithm();
		$ivLen = openssl_cipher_iv_length($cryptAlgorithm);
		$iv = $ivLen > 0 ? random_bytes($ivLen) : '';
		$payload = $iv . openssl_encrypt($data, $cryptAlgorithm, $this->getDerivedEncryptionKey(), OPENSSL_RAW_DATA, $iv);
		$version = chr(self::ENCRYPTION_VERSION_DERIVED);
		return $version . $this->computeDerivedHmac($version, $payload) . $payload;
	}

	/**
	 * Decrypts data in the {@see ENCRYPTION_VERSION_DERIVED} format.
	 * @param string $data data to be decrypted.
	 * @return null|false|string the decrypted data; `false` when the HMAC is valid and the
	 *   cipher fails; null when the data does not carry the version byte and a valid HMAC.
	 * @since 4.3.3
	 */
	protected function decryptDerived($data)
	{
		$version = chr(self::ENCRYPTION_VERSION_DERIVED);
		$hmacLen = $this->strlen(hash($this->getHashAlgorithm(), '', true));
		$ivLen = openssl_cipher_iv_length($this->getCryptAlgorithm());
		if ($this->strlen($data) < 1 + $hmacLen + $ivLen || $data[0] !== $version) {
			return null;
		}
		$payload = $this->substr($data, 1 + $hmacLen);
		if (!hash_equals($this->computeDerivedHmac($version, $payload), $this->substr($data, 1, $hmacLen))) {
			return null;
		}
		$iv = $this->substr($payload, 0, $ivLen);
		return openssl_decrypt($this->substr($payload, $ivLen), $this->getCryptAlgorithm(), $this->getDerivedEncryptionKey(), OPENSSL_RAW_DATA, $iv);
	}

	/**
	 * Computes the HMAC of the {@see ENCRYPTION_VERSION_DERIVED} format. The cipher name is
	 * part of the input, so data encrypted under another CryptAlgorithm fails the HMAC.
	 * @param string $version the version byte.
	 * @param string $payload the IV followed by the ciphertext.
	 * @return string the raw HMAC
	 * @since 4.3.3
	 */
	protected function computeDerivedHmac($version, $payload)
	{
		$key = $this->deriveKey($this->getValidationKey(), 64, 'prado:securitymanager:v2:authenticate');
		return hash_hmac($this->getHashAlgorithm(), $version . strtolower($this->getCryptAlgorithm()) . "\0" . $payload, $key, true);
	}

	/**
	 * @return string the cipher key of the {@see ENCRYPTION_VERSION_DERIVED} format: the bytes
	 *   {@see getCryptAlgorithm CryptAlgorithm} takes, derived from {@see getEncryptionKey
	 *   EncryptionKey}.
	 * @since 4.3.3
	 */
	protected function getDerivedEncryptionKey()
	{
		$cryptAlgorithm = strtolower($this->getCryptAlgorithm());
		return $this->deriveKey($this->getEncryptionKey(), $this->getCipherKeyLength($cryptAlgorithm), 'prado:securitymanager:v2:encrypt:' . $cryptAlgorithm);
	}

	/**
	 * Returns the key length of a cipher. PHP 8.2 reports it for every cipher; PHP 8.1 has no
	 * such function, so the length comes from {@see parseCipherKeyLength()}.
	 * @param string $cipher the lowercase cipher name.
	 * @throws TNotSupportedException if PHP 8.1 runs and the cipher name does not state its key length.
	 * @return int the key length in bytes
	 * @since 4.3.3
	 */
	protected function getCipherKeyLength(string $cipher): int
	{
		$length = function_exists('openssl_cipher_key_length') ? openssl_cipher_key_length($cipher) : false;
		return $length !== false ? $length : $this->parseCipherKeyLength($cipher);
	}

	/**
	 * Reads the key length from the name of an AES, ARIA or Camellia cipher in a mode whose
	 * key is that length, such as `aes-256-cbc`.
	 * @param string $cipher the lowercase cipher name.
	 * @throws TNotSupportedException if the name is not one of those ciphers.
	 * @return int the key length in bytes
	 * @since 4.3.3
	 */
	protected function parseCipherKeyLength(string $cipher): int
	{
		if (preg_match('/^(?:aes|aria|camellia)-(128|192|256)-(?:cbc|cfb|cfb1|cfb8|ctr|ofb|ecb)$/', $cipher, $match) !== 1) {
			throw new TNotSupportedException('securitymanager_cipher_key_length_unknown', $cipher);
		}
		return (int) $match[1] >> 3;
	}

	/**
	 * Derives a key with HKDF (RFC 5869) over {@see KEY_DERIVATION_ALGORITHM}. Each info string
	 * yields an independent key, and the result is kept until a key property changes.
	 * @param string $key the EncryptionKey or ValidationKey.
	 * @param int $length the number of bytes to derive.
	 * @param string $info the purpose of the derived key.
	 * @return string the raw derived key
	 * @since 4.3.3
	 */
	protected function deriveKey($key, int $length, string $info)
	{
		return $this->_derivedKeys[$info] ??= hash_hkdf(self::KEY_DERIVATION_ALGORITHM, $key, $length, $info);
	}

	/**
	 * Encrypts data in the {@see ENCRYPTION_VERSION_LEGACY} format.
	 *
	 * When {@see getUseEncryptionHmac UseEncryptionHmac} is `true`, the output is prefixed
	 * with a raw HMAC (computed over the IV+ciphertext using {@see getValidationKey ValidationKey}
	 * and {@see getHashAlgorithm HashAlgorithm}), producing an authenticated ciphertext.
	 * Layout: `[HMAC][IV][ciphertext(base64)]`.
	 *
	 * @param string $data data to be encrypted.
	 * @return string the encrypted data
	 * @since 4.3.3
	 */
	protected function encryptLegacy($data)
	{
		$key = hash($this->getEncryptionKeyAlgorithm(), $this->getEncryptionKey());
		$cryptAlgorithm = $this->getCryptAlgorithm();
		$iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($cryptAlgorithm));
		$ciphertext = $iv . openssl_encrypt($data, $cryptAlgorithm, $key, 0, $iv);
		if ($this->getUseEncryptionHmac()) {
			$hmac = hash_hmac($this->getHashAlgorithm(), $ciphertext, $this->getValidationKey(), true);
			return $hmac . $ciphertext;
		}
		return $ciphertext;
	}

	/**
	 * Decrypts data in the {@see ENCRYPTION_VERSION_LEGACY} format.
	 *
	 * This method always attempts HMAC verification first, regardless of the current
	 * {@see getUseEncryptionHmac UseEncryptionHmac} setting. If the leading bytes form a
	 * valid HMAC over the remainder (verified with {@see getValidationKey ValidationKey}
	 * and {@see getHashAlgorithm HashAlgorithm}), the HMAC is stripped and the authenticated
	 * payload is decrypted. If HMAC verification fails, the method falls back to plain
	 * (unauthenticated) CBC decryption of the full input.
	 *
	 * This dual-path behavior means ciphertext produced before or after the property
	 * changes is always decryptable, enabling seamless migration in both directions.
	 *
	 * @param string $data data to be decrypted.
	 * @return false|string the decrypted data, or `false` on failure (including
	 *   detected HMAC tampering when the ciphertext carries a valid HMAC header)
	 * @since 4.3.3
	 */
	protected function decryptLegacy($data)
	{
		$key = hash($this->getEncryptionKeyAlgorithm(), $this->getEncryptionKey());
		$cryptAlgorithm = $this->getCryptAlgorithm();

		// Always probe for an HMAC header first.  The HMAC is a fixed-length raw-binary
		// digest, so we can compute its expected length from a dummy call.  If the stored
		// digest matches a freshly computed one over the remaining bytes, the ciphertext is
		// authenticated; strip the HMAC and decrypt only the IV+ciphertext payload.
		// Falling back to plain decryption when HMAC is absent lets data encrypted without
		// UseEncryptionHmac be read back after the property is enabled, and vice-versa.
		//
		// Note: native strlen() is used here intentionally.
		$hmacLen = strlen(hash_hmac($this->getHashAlgorithm(), '', $this->getValidationKey(), true));
		if ($this->strlen($data) > $hmacLen) {
			$storedHmac = $this->substr($data, 0, $hmacLen);
			$payload = $this->substr($data, $hmacLen);
			$expectedHmac = hash_hmac($this->getHashAlgorithm(), $payload, $this->getValidationKey(), true);
			if (hash_equals($expectedHmac, $storedHmac)) {
				// Authenticated path: HMAC is valid — decrypt the inner IV+ciphertext.
				$ivLen = openssl_cipher_iv_length($cryptAlgorithm);
				$iv = $this->substr($payload, 0, $ivLen);
				return openssl_decrypt($this->substr($payload, $ivLen), $cryptAlgorithm, $key, 0, $iv);
			}
		}

		// Plain (unauthenticated) path: treat the full input as IV+ciphertext.
		$ivLen = openssl_cipher_iv_length($cryptAlgorithm);
		$iv = $this->substr($data, 0, $ivLen);
		return openssl_decrypt($this->substr($data, $ivLen), $cryptAlgorithm, $key, 0, $iv);
	}

	/**
	 * Prefixes data with an HMAC.
	 * @param string $data data to be hashed.
	 * @return string data prefixed with HMAC
	 */
	public function hashData($data)
	{
		$hmac = $this->computeHMAC($data);
		return $hmac . $data;
	}

	/**
	 * Validates if data is tampered.
	 * @param string $data data to be validated. The data must be previously
	 * generated using {@see hashData()}.
	 * @return false|string the real data with HMAC stripped off. False if the data
	 * is tampered.
	 */
	public function validateData($data)
	{
		$len = $this->strlen($this->computeHMAC('test'));

		if ($this->strlen($data) < $len) {
			return false;
		}

		$hmac = $this->substr($data, 0, $len);
		$data2 = $this->substr($data, $len);
		return hash_equals($this->computeHMAC($data2), $hmac) ? $data2 : false;
	}

	/**
	 * Computes the HMAC for the data with {@see getValidationKey ValidationKey}.
	 * @param string $data data to be generated HMAC
	 * @return string the HMAC for the data
	 */
	protected function computeHMAC($data)
	{
		return hash_hmac($this->getHashAlgorithm(), $data, $this->getValidationKey());
	}

	/**
	 * When `hash_hmac_algos` exists it is called and results returned.
	 * Otherwise, this calls `hash_algos` and its results are returned.
	 * @return array Array of supported hash methods, eg md5, sha1, sha256
	 * @since 4.3.3
	 */
	public function supportedHashAlgorithms()
	{
		return function_exists('hash_hmac_algos') ? hash_hmac_algos() : hash_algos();
	}

	/**
	 * When `openssl_get_cipher_methods` exists it is called and results returned.
	 * @return array Array of supported cipher methods, e.g. aes-256-cbc, aes-256-gcm
	 * @since 4.3.3
	 */
	public function supportedCipherAlgorithms()
	{
		return function_exists('openssl_get_cipher_methods') ? openssl_get_cipher_methods() : [];
	}

	/**
	 * Returns the length of the given string.
	 * If available uses the multibyte string function mb_strlen.
	 * @param string $string $string the string being measured for length
	 * @return int the length of the string
	 */
	private function strlen($string)
	{
		return $this->_mbstring ? mb_strlen($string, '8bit') : strlen($string);
	}

	/**
	 * Returns the portion of string specified by the start and optional length parameters.
	 * If available uses the multibyte string function mb_substr.
	 * When $length is omitted (null) the substring extends to the end of the string,
	 * mirroring the behaviour of the native substr() and mb_substr() functions.
	 * @param string $string the input string. Must be one character or longer.
	 * @param int $start the starting position
	 * @param ?int $length the desired portion length, or null to read to the end
	 * @return string the extracted part of string, or FALSE on failure or an empty string.
	 */
	private function substr($string, $start, $length = null)
	{
		return $this->_mbstring ? mb_substr($string, $start, $length, '8bit') : substr($string, $start, $length);
	}
}
