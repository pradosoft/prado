# Security/TSecurityManager

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TSecurityManager`**

## Class Info
**Location:** `framework/Security/TSecurityManager.php`
**Namespace:** `Prado\Security`

## Overview
Provides cryptographic utilities: HMAC generation, data hashing/validation, and encryption/decryption. Used internally for page-state signing and cookie token validation. Registered with the application via `init()` → `$app->setSecurityManager($this)`.

## Configuration

```xml
<modules>
    <module id="security" class="Prado\Security\TSecurityManager"
        ValidationKey="your-secret-validation-key"
        EncryptionKey="your-secret-encryption-key"
        HashAlgorithm="sha256"
        CryptAlgorithm="aes-256-cbc"
        EncryptionVersion="2"
        UseEncryptionHmac="true" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'security' => [
            'class' => 'Prado\Security\TSecurityManager',
            'properties' => [
                'ValidationKey' => 'your-secret-validation-key',
                'EncryptionKey' => 'your-secret-encryption-key',
                'EncryptionVersion' => '2',
                'UseEncryptionHmac' => 'true',
            ],
        ],
    ],
];
```

## Constants

| Constant | Description |
|----------|-------------|
| `STATE_VALIDATION_KEY` | Global state key for persisting the auto-generated validation key |
| `STATE_ENCRYPTION_KEY` | Global state key for persisting the auto-generated encryption key |
| `ENCRYPTION_VERSION_LEGACY` | `1`, the 4.3 encryption format. @since 4.3.3 |
| `ENCRYPTION_VERSION_DERIVED` | `2`, the format with HKDF derived keys and a mandatory HMAC; the 4.4 default. @since 4.3.3 |
| `KEY_DERIVATION_ALGORITHM` | `sha512`, the HKDF hash of the version `2` keys. @since 4.3.3 |

## Key Properties

| Property | Default | Description |
|----------|---------|-------------|
| `ValidationKey` | auto-generated | Private key for HMAC generation; a generated key is 64 hexadecimal characters (256 bits) and is persisted in global state. Empty value throws `securitymanager_validationkey_invalid` |
| `EncryptionKey` | auto-generated | Key for encrypt/decrypt; generated and persisted like `ValidationKey`. Empty value throws `securitymanager_encryptionkey_invalid` |
| `HashAlgorithm` | `sha256` | Hash algorithm for HMAC (any value from `supportedHashAlgorithms()`); else `securitymanager_hash_algorithm_invalid` |
| `CryptAlgorithm` | `aes-256-cbc` | OpenSSL cipher algorithm (any value from `supportedCipherAlgorithms()`); else `securitymanager_crypt_algorithm_invalid` |
| `EncryptionVersion` | `1` | Format `encrypt()` writes: `1` legacy, `2` derived keys. `decrypt()` reads both. Any other value throws `securitymanager_encryption_version_invalid`. @since 4.3.3 |
| `EncryptionKeyAlgorithm` | `md5` | Algorithm used to hash `EncryptionKey` before passing to OpenSSL in the version `1` format. @since 4.3.3 |
| `UseEncryptionHmac` | `false` | When `true`, `encrypt()` prepends an HMAC over `[IV][ciphertext]` to enable authenticated encryption, and `decrypt()` returns `false` for input without a valid HMAC. @since 4.3.3 |

## Key Methods

| Method | Description |
|--------|-------------|
| `hashData(string $data): string` | Prefixes data with HMAC (hex) |
| `validateData(string $data): string\|false` | Strips and validates HMAC; returns raw data or `false` |
| `encrypt(string $data): string` | Encrypts in the `EncryptionVersion` format through `encryptLegacy()` or `encryptDerived()` |
| `decrypt(string $data): string\|false` | `decryptDerived()` first; when it returns null, `decryptLegacy()` |
| `encryptLegacy()` / `decryptLegacy()` | Protected: the version `1` format. @since 4.3.3 |
| `encryptDerived()` / `decryptDerived()` | Protected: the version `2` format; `decryptDerived()` returns null when the version byte or HMAC does not match. @since 4.3.3 |
| `computeDerivedHmac($version, $payload)` / `getDerivedEncryptionKey()` | Protected: the version `2` HMAC and cipher key. @since 4.3.3 |
| `getCipherKeyLength(string $cipher): int` / `parseCipherKeyLength()` | Protected: cipher key length in bytes; the parser is the PHP 8.1 fallback. @since 4.3.3 |
| `deriveKey($key, int $length, string $info): string` | Protected: HKDF-SHA512 of a key property, cached per info string until a key property changes. @since 4.3.3 |
| `computeHMAC(string $data): string` | Protected: computes `hash_hmac(algo, data, validationKey)` |
| `supportedHashAlgorithms(): array` | @since 4.3.3 — returns `hash_hmac_algos()` or `hash_algos()` |
| `supportedCipherAlgorithms(): array` | @since 4.3.3 — returns `openssl_get_cipher_methods()` |

## Encryption Formats (`EncryptionVersion`)

| | Version `1` (default) | Version `2` |
|---|---|---|
| Layout | `[HMAC raw, optional][IV raw][ciphertext base64]` | `[0x02][HMAC raw][IV raw][ciphertext raw]` |
| Cipher key | hex `hash(EncryptionKeyAlgorithm, EncryptionKey)`; OpenSSL reads the first 32 characters, 128 bits | `hash_hkdf('sha512', EncryptionKey, cipher key length, 'prado:securitymanager:v2:encrypt:<cipher>')` |
| HMAC key | `ValidationKey` | `hash_hkdf('sha512', ValidationKey, 64, 'prado:securitymanager:v2:authenticate')` |
| HMAC input | IV + ciphertext | version byte + lowercase cipher name + `"\0"` + IV + ciphertext |
| Authentication | `UseEncryptionHmac` | always |

- The version `2` bytes are the same on 4.3.3 and 4.4, so each reads what the other writes. `testDecryptsCiphertextWrittenByPrado44` holds a 4.4 ciphertext.
- 4.3.2 and earlier read only version `1`.
- PHP 8.1 has no `openssl_cipher_key_length()`. `getCipherKeyLength()` then calls `parseCipherKeyLength()`, which reads the length from an `aes`, `aria` or `camellia` name in the `cbc`, `cfb`, `cfb1`, `cfb8`, `ctr`, `ofb` or `ecb` mode and throws `securitymanager_cipher_key_length_unknown` for any other cipher.
- `decryptDerived()` returns null for input without the version byte and a valid HMAC, and `decrypt()` then reads the input as version `1`.

## Authenticated Encryption (`UseEncryptionHmac`)

`UseEncryptionHmac` adds the HMAC to the version `1` format; version `2` always carries one.

When `UseEncryptionHmac=true`, encrypted data layout is:

```
[HMAC (raw, N bytes)] [IV (raw, iv_len bytes)] [ciphertext (base64)]
```

`decrypt()` of version `1` input tries HMAC verification first:
- HMAC valid → strips it, decrypts the authenticated payload, returns plaintext or `false` on cipher failure.
- HMAC absent/invalid, `UseEncryptionHmac=true` → `false`.
- HMAC absent/invalid, `UseEncryptionHmac=false` → unauthenticated decryption of the full input; input shorter than the IV is `false`.

Data encrypted with `UseEncryptionHmac=false` does not decrypt once the property is `true`. Data encrypted with `true` decrypts with either value. The rule covers both encryption versions: `EncryptionVersion="2"` with `UseEncryptionHmac="true"` accepts authenticated input only.

## Gotchas

- **Exceptions** — `encrypt()`/`decrypt()` throw `securitymanager_openssl_required`; `parseCipherKeyLength()` throws `securitymanager_cipher_key_length_unknown` (PHP 8.1 with a cipher it cannot size).
- **Changing a key property** — `setValidationKey()`/`setEncryptionKey()` clear the derived-key cache; changing `HashAlgorithm` or `CryptAlgorithm` makes existing version `2` data fail its HMAC.
- **OpenSSL required** — `encrypt()` and `decrypt()` throw `TNotSupportedException` if the `openssl` extension is absent.
- **`EncryptionVersion` defaults to `1`** for backward compatibility; the version `1` cipher key holds 128 bits with any `EncryptionKeyAlgorithm`. New deployments set `EncryptionVersion="2"`.
- **Generated keys hold 256 bits** — `generateRandomKey()` returns 64 hexadecimal characters. A key persisted by 4.3.2 holds 128 bits until it is replaced.
- **`UseEncryptionHmac` defaults to `false`** for backward compatibility. New deployments should enable it.
- **Key generation needs a random source** — `generateRandomKey()` returns `bin2hex(random_bytes(32))` and lets the `random_bytes()` exception propagate; there is no fallback key.
- **Empty keys are rejected** — `setValidationKey('')` and `setEncryptionKey('')` throw `TInvalidDataValueException`.
- **mbstring** — when the `mbstring` extension is present, binary-safe `mb_strlen`/`mb_substr` with `'8bit'` encoding are used internally to avoid multibyte-string splitting errors.

## See Also

- [TAuthManager](./TAuthManager.md) - Uses security manager for cookies and session tokens

## Change Log

- 4.3.3 — `decrypt()` returns `false` for input shorter than the IV instead of a `TPhpErrorException` from `openssl_decrypt()`.
- 4.3.3 — `decrypt()` with `UseEncryptionHmac` on returns `false` for input without a valid HMAC; it decrypted such input unauthenticated.
- 4.3.3 — Key generation throws without a random source; the predictable `mt_rand()`/`uniqid()` fallback is gone.
