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
        UseEncryptionHmac="true" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'security' => [
            'class' => 'Prado\Security\TSecurityManager',
            'properties' => ['EncryptionKey' => 'your-secret-encryption-key', 'ValidationKey' => 'your-secret-validation-key'],
        ],
    ],
];
```

## Constants

| Constant | Description |
|----------|-------------|
| `STATE_VALIDATION_KEY` | Global state key for persisting the auto-generated validation key |
| `STATE_ENCRYPTION_KEY` | Global state key for persisting the auto-generated encryption key |
| `ENCRYPTION_VERSION_LEGACY` | `1`, the Prado 4.3 `encrypt()` format @since 4.4.0 |
| `ENCRYPTION_VERSION_DERIVED` | `2`, the `encrypt()` format with HKDF derived keys @since 4.4.0 |
| `KEY_DERIVATION_ALGORITHM` | `sha512`, the HKDF hash of the version 2 keys @since 4.4.0 |

## Key Properties

| Property | Default | Description |
|----------|---------|-------------|
| `ValidationKey` | auto-generated, 64 hex characters | Private key for HMAC generation; persisted in global state when auto-generated |
| `CookieValidationKey` | derived | Private key for cookie HMACs; defaults to `hash_hmac(HashAlgorithm, 'prado:cookie', ValidationKey)`. Changing it invalidates every signed cookie and no other data. @since 4.4.0 |
| `EncryptionKey` | auto-generated, 64 hex characters | Key for encrypt/decrypt; persisted in global state when auto-generated |
| `EncryptionVersion` | `2` | Format `encrypt()` writes: `2` derived keys, `1` Prado 4.3. `decrypt()` reads both. @since 4.4.0 |
| `HashAlgorithm` | `sha256` | Hash algorithm for HMAC (any value from `hash_hmac_algos()`) |
| `CryptAlgorithm` | `aes-256-cbc` | OpenSSL cipher algorithm |
| `EncryptionKeyAlgorithm` | `sha256` | Version 1 only: algorithm used to hash `EncryptionKey` before passing to OpenSSL. Prado 4.3 defaulted to `md5`. @since 4.3.3 |
| `UseEncryptionHmac` | `true` (4.4.0) | Version 1 only: when `true`, `encrypt()` prepends an HMAC over `[IV][ciphertext]` and `decrypt()` returns `false` for input without a valid HMAC. When `false`, `decrypt()` still honors a valid HMAC prefix and otherwise decrypts plain input. @since 4.3.3 |

## Key Methods

| Method | Description |
|--------|-------------|
| `hashData(string $data): string` | Prefixes data with HMAC (hex) |
| `validateData(string $data): string\|false` | Strips and validates HMAC; returns raw data or `false` |
| `hashCookieData(string $data): string` | Prefixes cookie data with an HMAC keyed by `CookieValidationKey` @since 4.4.0 |
| `validateCookieData(string $data): string\|false` | Validates `hashCookieData()` output @since 4.4.0 |
| `encrypt(string $data): string` | Encrypts with OpenSSL in the `EncryptionVersion` format; returns binary |
| `decrypt(string $data): string\|false` | Reads version 2 when the version byte and HMAC are valid, version 1 otherwise; `false` on failure |
| `encryptDerived()` / `decryptDerived()` | Protected: the version 2 format; `decryptDerived()` returns null for input that is not valid version 2 @since 4.4.0 |
| `encryptLegacy()` / `decryptLegacy()` | Protected: the version 1 format @since 4.4.0 |
| `deriveKey(string $key, int $length, string $info): string` | Protected: HKDF-SHA512, cached per info string until a key property changes @since 4.4.0 |
| `computeHMAC(string $data): string` | Protected: computes `hash_hmac(algo, data, validationKey)` |
| `computeCookieHMAC(string $data): string` | Protected: computes `hash_hmac(algo, data, cookieValidationKey)` @since 4.4.0 |
| `supportedHashAlgorithms(): array` | @since 4.3.3 — returns `hash_hmac_algos()` or `hash_algos()` |
| `supportedCipherAlgorithms(): array` | @since 4.3.3 — returns `openssl_get_cipher_methods()` |

## Encryption Formats (`EncryptionVersion`)

| | Version 2 (default) | Version 1 (Prado 4.3) |
|---|---|---|
| Layout | `[0x02][HMAC raw][IV raw][ciphertext raw]` | `[HMAC raw, optional][IV raw][ciphertext base64]` |
| Cipher key | `hash_hkdf('sha512', EncryptionKey, cipher key length, 'prado:securitymanager:v2:encrypt:<cipher>')` | `hash(EncryptionKeyAlgorithm, EncryptionKey)` in hex; OpenSSL reads 32 characters, 128 bits |
| HMAC key | `hash_hkdf('sha512', ValidationKey, 64, 'prado:securitymanager:v2:authenticate')` | `ValidationKey` |
| HMAC input | version byte, cipher name, `\0`, IV, ciphertext | IV, ciphertext |
| Authenticated | always | when `UseEncryptionHmac=true` |

- `decrypt()` tries version 2 first. Input without the version byte and a valid version 2 HMAC goes to the version 1 path, so a legacy blob whose first byte is `0x02` still decrypts.
- The version 2 HMAC covers the cipher name. Data encrypted under another `CryptAlgorithm` fails the HMAC and never reaches the cipher.
- A derived key is as strong as its source property. Generated keys hold 256 bits. A 4.3 generated key in global state holds 128 bits until it is replaced.
- Prado 4.3 reads only version 1. A mixed 4.3 and 4.4 cluster sets `EncryptionVersion="1"` on the 4.4 nodes.
- A new format takes the next version number, a new `encryptX()`/`decryptX()` pair, and a new HKDF info prefix.

## Version 1 Authentication (`UseEncryptionHmac`)

When `UseEncryptionHmac=true`, version 1 encrypted data layout is:

```
[HMAC (raw, N bytes)] [IV (raw, iv_len bytes)] [ciphertext (base64)]
```

`decrypt()` checks the leading bytes as an HMAC over the remainder first:
- HMAC valid → strips it, decrypts the authenticated payload, returns plaintext or `false` on cipher failure.
- HMAC absent/invalid, `UseEncryptionHmac=true` → `false`. Altered or stripped ciphertext is rejected.
- HMAC absent/invalid, `UseEncryptionHmac=false` → unauthenticated decryption of the full input.

Turning the property off keeps HMAC-encrypted data readable. Turning it on makes data encrypted while it was off unreadable; an application keeping such data re-encrypts it first or leaves the property off until the data expires. Before 4.4.0, `decrypt()` fell back to unauthenticated decryption with the property on, which let altered or stripped ciphertext decrypt.

## Gotchas

- **OpenSSL required** — `encrypt()` and `decrypt()` throw `TNotSupportedException` if the `openssl` extension is absent.
- **`EncryptionKeyAlgorithm` defaults to `sha256`** since 4.4.0. Set it to `md5` to decrypt data encrypted under the Prado 4.3 default.
- **`UseEncryptionHmac` defaults to `true`** since 4.4.0, and `decrypt()` then rejects ciphertext without an HMAC. Data encrypted under the 4.3 default (no HMAC) decrypts only with `UseEncryptionHmac="false"`.
- **Key generation needs a system source of randomness** — `generateRandomKey()` calls `random_bytes()` and lets `\Random\RandomException` propagate. There is no fallback generator.
- **Empty keys are rejected** — `setValidationKey('')`, `setCookieValidationKey('')`, and `setEncryptionKey('')` throw `TInvalidDataValueException`.
- **Cookies use `CookieValidationKey`** — `THttpRequest`/`THttpResponse` cookie validation, the `TAuthManager` auto-login cookie, and the `TUserManager` auto-login token. Set it to sign out every remembered user without touching page state or encrypted data.
- **Bytes, not characters** — HMAC and IV splitting use `strlen()` and `substr()`, which count bytes; PHP 8 removed `mbstring.func_overload`, so the old `mb_strlen(..., '8bit')` guard is gone.

## See Also

- [TAuthManager](./TAuthManager.md) - Uses security manager for cookies and session tokens
